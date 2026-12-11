<?php
declare(strict_types=1);
namespace Modules\Network\Controllers;
use App\Foundation\Request;
use App\Foundation\Response;
use Modules\Network\Services\IpAllocatorService;

class NetworkController {
    private IpAllocatorService $ips;
    public function __construct(IpAllocatorService $ips) { $this->ips = $ips; }

    public function index(): Response {
        $agentError = '';
        try {
            $r = app('provisioning')->execute('net.addr.list', []);
            $bound = self::parseAddrList((string) ($r['output'] ?? ''));
        } catch (\Throwable $e) {
            $bound = [];
            $agentError = 'Live address list unavailable: ' . $e->getMessage();
            app('logger')->warning('Network page degraded: ' . $e->getMessage());
        }
        $accounts = app('db')->select(
            'SELECT a.*, COUNT(DISTINCT w.`id`) AS `sites`,
                    SUM(CASE WHEN w.`ipv4_address` IS NOT NULL AND w.`ipv4_address` != ? THEN 1 ELSE 0 END) AS `v4sites`
             FROM `accounts` a LEFT JOIN `websites` w ON w.`account_id` = a.`id`
             GROUP BY a.`id` ORDER BY a.`username`',
            ['']
        );
        $content = view('admin/network/index', [
            'title' => t('adm.title_ip_management'),
            'enabled' => $this->ips->enabled(),
            'prefix' => $this->currentPrefix(),
            'bound' => $bound,
            'agentError' => $agentError,
            'pool' => $this->ips->pool(),
            'accounts' => $accounts,
            'sharedIp' => (string) env('PANEL_PUBLIC_IP', ''),
            'appNetns' => app(\Modules\Network\Services\AppNetnsService::class)->enabled(),
        ], 'layouts/admin');
        return new Response((string)$content);
    }

    public function saveSettings(Request $request): Response {
        $enable = (bool) $request->input('enabled');
        $prefix = trim((string) $request->input('prefix', ''));
        try {
            if ($prefix !== '') {
                $hasAssigned = app('db')->selectOne(
                    "SELECT `id` FROM `accounts` WHERE `ipv6_address` IS NOT NULL AND `ipv6_address` != '' LIMIT 1"
                );
                if ($hasAssigned !== null) {
                    $current = $this->currentPrefix();
                    if (strtolower($prefix) !== strtolower($current)) {
                        throw new \RuntimeException('Release all assigned addresses before changing the prefix.');
                    }
                }
                $this->ips->setPrefix($prefix);
            }
            $wasOff = !$this->ips->enabled();
            $this->ips->setEnabled($enable);
            // L-14 app network namespaces (independent toggle).
            $appNetns = app(\Modules\Network\Services\AppNetnsService::class);
            $netnsOn = (bool) $request->input('app_netns');
            $netnsWas = $appNetns->enabled();
            $appNetns->setEnabled($netnsOn);
            audit('network.settings.saved', null, null, ['enabled' => $enable, 'app_netns' => $netnsOn]);
            // Freshly enabling assigns nothing by itself (backfill is an
            // explicit admin action) — but the daemon state must converge.
            if ($netnsOn !== $netnsWas) {
                app('session')->flash('success', $netnsOn ? 'App network namespaces enabled. Restart each app (or deploy) to join its namespace.' : 'App network namespaces disabled. Restart each app to return it to loopback.');
                return Response::redirect('/admin/network');
            }
            if ($enable && $wasOff) {
                app('session')->flash('success', 'IP management enabled. Allocate addresses per account below (or run the backfill).');
            } else {
                app('session')->flash('success', 'Network settings saved.');
            }
        } catch (\Throwable $e) {
            app('session')->flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/network');
    }

    public function poolAdd(Request $request): Response {
        try {
            $this->ips->poolAdd(
                (string) $request->input('address', ''),
                max(1, min(32, (int) $request->input('prefixlen', 32))),
                (string) $request->input('note', '')
            );
            app('session')->flash('success', 'Address added to the pool and bound.');
        } catch (\Throwable $e) {
            app('session')->flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/network');
    }

    public function poolDelete(int $id): Response {
        try {
            $this->ips->poolDelete($id);
            app('session')->flash('success', 'Pool address removed.');
        } catch (\Throwable $e) {
            app('session')->flash('error', $e->getMessage());
        }
        return Response::redirect('/admin/network');
    }

    public function allocate(int $id): Response {
        $account = app('db')->selectOne('SELECT * FROM `accounts` WHERE `id` = ?', [$id]);
        if ($account === null) {
            return Response::redirect('/admin/network');
        }
        try {
            $addr = $this->ips->allocateForAccount($account);
            $this->ips->applyAccountIps($id);
            app('session')->flash('success', 'Allocated ' . $addr . ' and applied to websites, DNS and mail.');
        } catch (\Throwable $e) {
            app('session')->flash('error', 'Allocation failed: ' . $e->getMessage());
        }
        return Response::redirect('/admin/network');
    }

    public function release(int $id): Response {
        $account = app('db')->selectOne('SELECT * FROM `accounts` WHERE `id` = ?', [$id]);
        if ($account === null) {
            return Response::redirect('/admin/network');
        }
        try {
            $this->ips->releaseForAccount($account);
            $this->ips->applyAccountIps($id);
            app('session')->flash('success', 'Address released; websites, DNS and mail reverted to shared.');
        } catch (\Throwable $e) {
            app('session')->flash('error', 'Release failed: ' . $e->getMessage());
        }
        return Response::redirect('/admin/network');
    }

    /**
     * Backfill: allocate missing dedicated IPv6 for every active account
     * and apply IP state everywhere (all websites, DNS, mail). The
     * one-click rollout for the whole fleet — and the converge path after
     * toggling the feature.
     */
    public function backfill(): Response {
        try {
            $res = $this->ips->backfill();
            $msg = 'Backfill done: ' . $res['allocated'] . ' allocated, ' . $res['applied'] . ' accounts applied.';
            if ($res['failed'] !== []) {
                $msg .= ' ' . count($res['failed']) . ' failed (see log).';
                app('logger')->warning('Network backfill failures: ' . json_encode($res['failed']));
            }
            app('session')->flash($res['failed'] === [] ? 'success' : 'error', $msg);
        } catch (\Throwable $e) {
            app('session')->flash('error', 'Backfill failed: ' . $e->getMessage());
        }
        return Response::redirect('/admin/network');
    }

    private function currentPrefix(): string {
        try {
            return $this->ips->prefix();
        } catch (\Throwable $e) {
            return IpAllocatorService::DEFAULT_PREFIX;
        }
    }

    /**
     * Parse `ip -o addr show` into rows (family/ifname/address). Panel-side
     * parse: the agent returns raw text (no schema to version).
     *
     * @return array<int, array{family:string, ifname:string, address:string}>
     */
    public static function parseAddrList(string $output): array {
        $rows = [];
        foreach (explode("\n", $output) as $line) {
            if (preg_match('/^\d+:\s+(\S+)\s+(inet6?)\s+(\S+)/', trim($line), $m)) {
                $rows[] = [
                    'family' => $m[2] === 'inet6' ? 'IPv6' : 'IPv4',
                    'ifname' => $m[1],
                    'address' => explode('/', $m[3])[0],
                ];
            }
        }
        return $rows;
    }
}
