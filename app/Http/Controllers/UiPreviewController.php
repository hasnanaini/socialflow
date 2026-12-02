<?php

namespace App\Http\Controllers;

use App\Support\SocialFlowPrototypeData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UiPreviewController extends Controller
{
    public function dashboard(): View
    {
        return view('pages.dashboard', [
            'queue' => SocialFlowPrototypeData::publicationQueue(),
            'accounts' => SocialFlowPrototypeData::socialAccounts(),
            'whatsappStatuses' => SocialFlowPrototypeData::whatsappStatuses(),
            'calendarEvents' => SocialFlowPrototypeData::calendarEvents(),
        ]);
    }

    public function studio(Request $request): View
    {
        $mediaItems = SocialFlowPrototypeData::mediaLibrary();
        $wordpressSites = SocialFlowPrototypeData::wordpressSites();

        $mode = $request->query('mode', 'social');
        $initialMode = in_array($mode, ['social', 'wordpress', 'template'], true) ? $mode : 'social';

        $date = (string) $request->query('date', '2026-12-01');
        $initialDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '2026-12-01';

        $requestedMedia = (string) $request->query('media', '');
        $matchedMedia = collect($mediaItems)->firstWhere('id', $requestedMedia);
        $initialMediaId = $matchedMedia['id'] ?? $mediaItems[0]['id'];

        $requestedSite = (string) $request->query('site', 'blog.kopinusantara.id');
        $availableSites = collect($wordpressSites)
            ->map(fn (array $site): ?string => parse_url($site['url'], PHP_URL_HOST) ?: null)
            ->filter()
            ->all();
        $initialSite = in_array($requestedSite, $availableSites, true) ? $requestedSite : ($availableSites[0] ?? 'blog.kopinusantara.id');

        return view('pages.studio', [
            'presets' => SocialFlowPrototypeData::platformPresets(),
            'accounts' => SocialFlowPrototypeData::socialAccounts(),
            'wordpressSites' => $wordpressSites,
            'mediaItems' => $mediaItems,
            'initialMode' => $initialMode,
            'initialDate' => $initialDate,
            'initialMediaId' => $initialMediaId,
            'initialSite' => $initialSite,
        ]);
    }

    public function media(): View
    {
        return view('pages.media', [
            'mediaItems' => SocialFlowPrototypeData::mediaLibrary(),
            'presets' => SocialFlowPrototypeData::platformPresets(),
        ]);
    }

    public function calendar(): View
    {
        return view('pages.calendar', [
            'events' => SocialFlowPrototypeData::calendarEvents(),
            'accounts' => SocialFlowPrototypeData::socialAccounts(),
            'wordpressSites' => SocialFlowPrototypeData::wordpressSites(),
        ]);
    }

    public function socialAccounts(): View
    {
        return view('pages.social-accounts', [
            'accounts' => SocialFlowPrototypeData::socialAccounts(),
            'connectors' => SocialFlowPrototypeData::platformConnectors(),
        ]);
    }

    public function wordpressSites(): View
    {
        return view('pages.wordpress-sites', [
            'sites' => SocialFlowPrototypeData::wordpressSites(),
        ]);
    }

    public function whatsappStatus(): View
    {
        return view('pages.whatsapp-status', [
            'statuses' => SocialFlowPrototypeData::whatsappStatuses(),
        ]);
    }

    public function team(): View
    {
        return view('pages.team', [
            'members' => SocialFlowPrototypeData::teamMembers(),
            'invitations' => SocialFlowPrototypeData::teamInvitations(),
            'roleMatrix' => SocialFlowPrototypeData::roleMatrix(),
        ]);
    }

    public function subscription(): View
    {
        return view('pages.subscription', [
            'plans' => SocialFlowPrototypeData::plans(),
            'payments' => SocialFlowPrototypeData::paymentsHistory(),
        ]);
    }

    public function settings(): View
    {
        return view('pages.settings', [
            'workspaces' => SocialFlowPrototypeData::workspaces(),
            'activityLogs' => SocialFlowPrototypeData::activityLogs(),
        ]);
    }

    public function superAdmin(): View
    {
        return view('pages.super-admin', [
            'workspaces' => SocialFlowPrototypeData::workspaces(),
            'plans' => SocialFlowPrototypeData::plans(),
            'presets' => SocialFlowPrototypeData::platformPresets(),
            'connectors' => SocialFlowPrototypeData::platformConnectors(),
            'aiProviders' => SocialFlowPrototypeData::aiProviders(),
        ]);
    }
}
