<?php

declare(strict_types=1);

namespace DH\AuditorFilament;

use DH\AuditorFilament\Tests\ViewerConfiguratorTest;
use DH\AuditorLaravel\AuditorServiceProvider;
use Filament\Panel;

/**
 * Turns the "auditor.viewer" options of the application into the ones of a viewer shown in the panel whose
 * AuditorPlugin has it: its path under the one of the panel, the domain, the middleware and the layout of the panel. The other
 * options (page size, activity graph, access log…) stay the ones of the application.
 *
 * @see ViewerConfiguratorTest
 */
final readonly class ViewerConfigurator
{
    public const string LAYOUT = 'auditor-filament::layout';

    /**
     * @param iterable<Panel> $panels  the panels of the application
     * @param mixed           $options "auditor.viewer", an array or a boolean
     *
     * @return mixed the options, as they were when no panel shows the viewer
     *
     * @throws \LogicException when two panels show the viewer, one with tenants, several domains or no authentication, or one
     *                         at its own root
     */
    public static function configure(iterable $panels, mixed $options): mixed
    {
        $host = null;
        $path = '';
        $domain = '';
        foreach ($panels as $panel) {
            if (!$panel->hasPlugin(AuditorPlugin::ID)) {
                continue;
            }

            $plugin = $panel->getPlugin(AuditorPlugin::ID);
            if (!$plugin instanceof AuditorPlugin || !$plugin->hasViewer()) {
                continue;
            }

            if ($host instanceof Panel) {
                throw new \LogicException(\sprintf('The audit log viewer has one URL: the panels "%s" and "%s" cannot both show it. Call viewer(false) on the AuditorPlugin of one of them.', $host->getId(), $panel->getId()));
            }

            if ($panel->hasTenancy()) {
                throw new \LogicException(\sprintf('The panel "%s" has tenants, which the audit log viewer does not know: it would show the entries of all of them. Call viewer(false) on its AuditorPlugin, and show the viewer in a panel without tenants.', $panel->getId()));
            }

            if (\count($panel->getDomains()) > 1) {
                throw new \LogicException(\sprintf('The audit log viewer has one URL: the panel "%s", which has several domains, cannot show it. Call viewer(false) on its AuditorPlugin, and show the viewer in a panel with one domain.', $panel->getId()));
            }

            // as Laravel reads the domain of a route
            $domain = preg_replace('~^https?://~', '', (string) (array_values($panel->getDomains())[0] ?? ''));
            if (str_contains((string) $domain, '{')) {
                throw new \LogicException(\sprintf('The audit log viewer has one URL: the panel "%s", whose domain "%s" has a parameter, cannot show it. Call viewer(false) on its AuditorPlugin, and show the viewer in a panel with one domain.', $panel->getId(), $domain));
            }

            if ([] === $panel->getAuthMiddleware()) {
                throw new \LogicException(\sprintf('The panel "%s" has no authentication middleware: anyone could read the audit log. Call viewer(false) on its AuditorPlugin, or authMiddleware() on the panel.', $panel->getId()));
            }

            if (str_contains($panel->getPath().$plugin->getPath(), '{')) {
                throw new \LogicException(\sprintf('The audit log viewer has one URL: the panel "%s", whose path has a parameter, cannot show it. Call viewer(false) on its AuditorPlugin, and show the viewer in another panel.', $panel->getId()));
            }

            $host = $panel;
            $path = mb_trim($plugin->getPath(), '/');
            if ('' === $path) {
                throw new \LogicException(\sprintf('The path of the audit log viewer in the panel "%s" is empty: its pages would take the ones of the panel. Give a path to its AuditorPlugin, such as path(\'audit\').', $panel->getId()));
            }
        }

        if (!$host instanceof Panel) {
            return $options;
        }

        $options = \is_array($options) ? $options : [];
        $middleware = [
            ...$host->getMiddleware(),
            ...$host->getAuthMiddleware(),
            // the checks Filament adds to each page of the panel
            ...($host->isEmailVerificationRequired() ? [$host->getEmailVerifiedMiddleware()] : []),
            ...($host->isMultiFactorAuthenticationRequired() ? [$host->getMultiFactorAuthenticationRequiredMiddleware()] : []),
        ];

        return [
            ...$options,
            'enabled' => true,
            'prefix' => mb_ltrim(mb_trim($host->getPath(), '/').'/'.$path, '/'),
            'domain' => '' === $domain ? null : $domain,
            // then the restrictions of the application, without the default middleware (nor the ones above, in options
            // read from a cached configuration)
            'middleware' => [
                ...$middleware,
                ...array_values(array_diff(AuditorServiceProvider::viewerOptions($options)['middleware'], ['web', 'auth'], $middleware)),
            ],
            'layout' => self::LAYOUT,
        ];
    }
}
