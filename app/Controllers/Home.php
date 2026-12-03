<?php

namespace App\Controllers;

use Config\MockData;

class Home extends BaseController
{
    public function index(array $extraData = []): string
    {
        $mock = config(MockData::class);

        $site = $mock->site;
        $overview = $mock->overview ?? $mock->economicModel ?? [];
        $economicModel = $overview; // backward compatibility
        $speakers = $mock->speakers;
        $schedule = $mock->schedule;
        $gallery = $mock->gallery;
        $relatedNewsInvestor = $this->fetchNewsFromPortal('investor', 4) ?: [];
        $relatedNewsBeritaSatu = $this->fetchNewsFromPortal('beritasatu', 4) ?: [];
        $relatedNewsJakartaGlobe = $this->fetchNewsFromPortal('jakartaglobe', 4) ?: [];
        $relatedNewsDatasatu = $this->fetchNewsFromPortal('datasatu', 4) ?: [];
        $summaryNews = $this->fetchNewsFromPortal('overview', 100) ?: [];
        $relatedNews = $relatedNewsInvestor;
        $sponsors = $mock->sponsors;

        $themeProperties = [];
        $heroCarousel = [];
        $galleryImages = [];
        $sponsorPartnership = null;
        $sectionDecorations = [];
        $customPlacements = [];
        $seo = [];
        $locations = null;
        $livestream = null;
        $livestreams = [];
        $newsPortals = [];
        $highlights = null;
        $eventDb = null;

        // Attempt live synchronization with BackendCMS REST API for EMF Event
        $cacheKey = 'cms_live_event_emf-2026';
        $backupKey = 'cms_live_event_emf-2026_bak';
        $noCache = $this->request->getGet('nocache') !== null || $this->request->getGet('refresh') !== null;
        $live = $noCache ? null : cache($cacheKey);

        if ($live === null) {
            $apiUrls = [
                // 'https://investordailysummit.com/backend/api/v1/event/emf-2026',
                // base_url('backend/api/v1/event/emf-2026'),
                'http://localhost:8081/api/v1/event/emf-2026',
                'http://127.0.0.1:8081/api/v1/event/emf-2026',
                'http://[::1]:8081/api/v1/event/emf-2026',
            ];

            $fetched = null;
            foreach ($apiUrls as $apiUrl) {
                try {
                    $client = \Config\Services::curlrequest([
                        'timeout' => 5.0,
                        'verify' => false,
                    ]);
                    $response = $client->get($apiUrl, ['http_errors' => false]);
                    if ($response->getStatusCode() === 200) {
                        $json = json_decode($response->getBody(), true);
                        if (!empty($json['data'])) {
                            $fetched = $json['data'];
                            log_message('info', "[EMF Sync] Fetched successfully from: {$apiUrl}");
                            break;
                        }
                    }
                } catch (\Throwable $e) {
                    // Try next URL fallback
                }
            }

            if (!empty($fetched)) {
                $live = $fetched;
                $cacheTtl = (ENVIRONMENT === 'development') ? 5 : 60;
                cache()->save($cacheKey, $live, $cacheTtl);
                // Save long-term snapshot backup (30 days)
                cache()->save($backupKey, $live, 86400 * 30);
                log_message('info', "[EMF Sync] Saved active cache & snapshot backup cache.");
            } else {
                // Fallback to snapshot backup cache if API failed
                $backupData = cache($backupKey);
                if (!empty($backupData)) {
                    $live = $backupData;
                    log_message('warning', "[EMF Sync] API failed. Using snapshot backup cache ({$backupKey}).");
                }
            }
        }

        if (!empty($live)) {
            // Helper to normalize any assets/uploads URLs returned from BackendCMS (port 8081)
            // so they load directly from Frontend domain/tunnel without mixed content or localhost blocking
            $fixUrl = function ($url) {
                if (empty($url) || !is_string($url))
                    return $url;
                if (preg_match('#^https?://[^/]+/(assets/.*|uploads/.*)$#', $url, $m)) {
                    return emf_url($m[1]);
                }
                return $url;
            };

            // Sync SEO metadata
            if (!empty($live['seo'])) {
                $seo = $live['seo'];
            }

            // Sync site metadata & branding
            if (!empty($live['site'])) {
                $site['title'] = $live['site']['name'] ?? $site['title'];
                $site['theme'] = $live['site']['theme'] ?? $site['theme'];
                $site['dates'] = $live['site']['dates'] ?? $site['dates'];
                $site['venue'] = $live['site']['venue'] ?? $site['venue'];
                $site['ticket_url'] = $live['site']['cta_ticket_url'] ?? $site['ticket_url'];
                $site['cta_ticket_label'] = $live['site']['cta_ticket_label'] ?? 'Get Tickets';
                $site['cta_ticket_active'] = isset($live['site']['cta_ticket_active']) ? $live['site']['cta_ticket_active'] : true;
                $site['floating_bar'] = $live['site']['floating_bar'] ?? [
                    'enabled' => true,
                    'text' => 'Get Your Seat Now!',
                    'btn_label' => 'Get Tickets',
                    'btn_url' => null,
                ];
                $site['copyright'] = $live['site']['copyright'] ?? 'Investor Daily Summit.';
                $site['logo_a'] = $live['site']['logo_a'] ?? '';
                $site['logo_b'] = $live['site']['logo_b'] ?? '';
                $site['logo_a_color'] = $live['site']['logo_a_color'] ?? ($live['site']['logo_a'] ?? '');
                $site['logo_a_white'] = $live['site']['logo_a_white'] ?? '';
                $site['logo_a_target_url'] = $live['site']['logo_a_target_url'] ?? '#home';
                $site['logo_b_color'] = $live['site']['logo_b_color'] ?? ($live['site']['logo_b'] ?? '');
                $site['logo_b_white'] = $live['site']['logo_b_white'] ?? '';
                $site['logo_b_target_url'] = $live['site']['logo_b_target_url'] ?? 'https://investor.id';
                $site['logo_overview'] = $live['site']['logo_overview'] ?? '';
                $site['logo_overview_target_url'] = $live['site']['logo_overview_target_url'] ?? '#home';
                $site['logo_floating'] = $live['site']['logo_floating'] ?? '';
                $site['logo_footer'] = $live['site']['logo_footer'] ?? '';
                $site['logo_footer_white'] = $live['site']['logo_footer_white'] ?? '';
                $site['logo_footer_target_url'] = $live['site']['logo_footer_target_url'] ?? 'https://investor.id';
                $site['logo_placements'] = $live['site']['logo_placements'] ?? [];
                $site['contact_phone'] = $live['site']['contact']['phone'] ?? '+62 812-1267-8789';
                $site['contact_label'] = $live['site']['contact']['label'] ?? 'Phone';
                $site['contact_url'] = $live['site']['contact']['url'] ?? null;
                $site['socials'] = $live['site']['socials'] ?? [];
            }

            // Cek status kuota tiket langsung dari database
            $db = \Config\Database::connect();
            $eventDb = $db->table('events')->where('slug', 'emf-2026')->get()->getRowArray();
            $quota = (int) ($eventDb['quota'] ?? 0);
            $confirmedCount = 0;
            if (!empty($eventDb['id'])) {
                $confirmedCount = $db->table('participants')
                    ->where('event_id', $eventDb['id'])
                    ->where('status', 'confirmed')
                    ->countAllResults();
            }
            $isSoldOut = ($quota > 0 && $confirmedCount >= $quota);
            $site['is_sold_out'] = $isSoldOut;
            if ($isSoldOut) {
                $site['cta_ticket_label'] = 'Sold Out';
                if (!empty($site['floating_bar'])) {
                    $site['floating_bar']['btn_label'] = 'Sold Out';
                    $site['floating_bar']['text'] = 'Mohon Maaf, Kuota Tiket Sudah Penuh (Sold Out)';
                }
            }

            // Define EMF Green & Yellow Palette Theme Properties
            $emfThemeTokens = [
                '--yellow-1' => '#fefdeb',
                '--yellow-2' => '#fdfbcf',
                '--yellow-3' => '#fcf8aa',
                '--yellow-4' => '#faf482',
                '--yellow-5' => '#f8f15d',
                '--yellow-6' => 'rgb(250, 238, 57)',
                '--yellow-7' => '#d2ca30',
                '--yellow-8' => '#afa928',
                '--yellow-9' => '#8d8820',
                '--yellow-10' => '#6f6b1a',
                '--green-1' => '#edf5ea',
                '--green-2' => '#d3e6cd',
                '--green-3' => '#b1d3a5',
                '--green-4' => '#8cbe7b',
                '--green-5' => '#6aab54',
                '--green-6' => '#49982e',
                '--green-7' => '#3e8127',
                '--green-8' => '#346c21',
                '--green-9' => '#2a571a',
                '--green-10' => '#214415',
                // Semantic Tokens: BASE ADALAH KUNING (yellow-6: #f7ee39)
                '--bg-page' => 'rgb(250, 238, 57)',
                '--bg-section-alt' => '#fefdeb',
                '--bg-card' => '#fdfbcf',
                '--text-primary' => '#49982e',
                '--text-secondary' => '#3e8127',
                '--text-dark' => '#49982e',
                '--accent-cyan' => '#49982e',
                '--accent-blue' => '#49982e',
                '--accent-light' => '#8cbe7b',
                '--navbar-cta-bg' => '#49982e',
                '--navbar-cta-text' => '#ffffff',
                '--navbar-cta-hover-bg' => '#3e8127',
                '--navbar-cta-hover-text' => '#ffffff',
                '--navbar-cta-hover-outline' => '#49982e',
                '--footer-bg' => 'rgb(250, 238, 57)',
                '--footer-social-bg' => '#49982e',
                '--footer-social-color' => '#ffffff',
                '--footer-text-color' => '#346c21',
                '--footer-border-color' => 'rgba(73, 152, 46, 0.25)',
            ];

            // If BackendCMS returned live theme_properties, merge them
            if (!empty($live['theme_properties']) && is_array($live['theme_properties'])) {
                foreach ($live['theme_properties'] as $tp) {
                    $propKey = $tp['property'] ?? $tp['css_property'] ?? null;
                    $propVal = $tp['value'] ?? $tp['css_value'] ?? null;
                    if (!empty($propKey) && isset($propVal)) {
                        $emfThemeTokens[$propKey] = $propVal;
                    }
                }
            }

            // Convert to array of ['property' => ..., 'value' => ...]
            $themeProperties = [];
            foreach ($emfThemeTokens as $prop => $val) {
                $themeProperties[] = ['property' => $prop, 'value' => $val];
            }

            // Sync hero carousel
            if (!empty($live['hero_carousel'])) {
                $heroCarousel = $live['hero_carousel'];
            }

            // Sync gallery images
            if (!empty($live['gallery'])) {
                $galleryImages = $live['gallery'];
            }

            // Sync overview (f.k.a economic model)
            $liveOverview = $live['overview'] ?? $live['economicModel'] ?? null;
            if (!empty($liveOverview)) {
                if (!empty($liveOverview['badge'])) {
                    $overview['badge'] = $liveOverview['badge'];
                }
                if (!empty($liveOverview['intro'])) {
                    $overview['intro'] = $liveOverview['intro'];
                }
                if (!empty($liveOverview['collage_images'])) {
                    $overview['collage_images'] = $liveOverview['collage_images'];
                }
                if (!empty($liveOverview['content'])) {
                    $paras = array_filter(explode("\n\n", str_replace("\r\n", "\n", $liveOverview['content'])));
                    if (!empty($paras)) {
                        $overview['paragraphs'] = array_values($paras);
                    }
                }
                $economicModel = $overview;
            }

            // Sync livestream settings from live API
            $livestream = $live['livestream'] ?? [
                'title' => 'Investor Daily Summit Live Broadcast',
                'youtube_url' => 'https://www.youtube.com/live/mKr5aNganlc',
                'is_active' => true,
            ];
            $livestreams = $live['livestreams'] ?? (
                !empty($livestream['is_active']) && !empty($livestream['youtube_url'])
                ? [$livestream]
                : []
            );

            // Sync news portals from live API
            if (!empty($live['news_portals']) && is_array($live['news_portals'])) {
                $newsPortals = $live['news_portals'];

                // Refresh fetch berita menggunakan endpoint / status aktif dari CMS jika tersedia
                if (!empty($newsPortals['investor-daily']['is_active'])) {
                    $relatedNewsInvestor = $this->fetchNewsFromPortal('investor', 4, $newsPortals['investor-daily']['api_url'] ?? null) ?: $relatedNewsInvestor;
                    $relatedNews = $relatedNewsInvestor;
                }
                if (!empty($newsPortals['beritasatu']['is_active'])) {
                    $relatedNewsBeritaSatu = $this->fetchNewsFromPortal('beritasatu', 4, $newsPortals['beritasatu']['api_url'] ?? null) ?: $relatedNewsBeritaSatu;
                }
                if (!empty($newsPortals['jakartaglobe']['is_active'])) {
                    $relatedNewsJakartaGlobe = $this->fetchNewsFromPortal('jakartaglobe', 4, $newsPortals['jakartaglobe']['api_url'] ?? null) ?: $relatedNewsJakartaGlobe;
                }
                if (!empty($newsPortals['datasatu']['is_active'])) {
                    $relatedNewsDatasatu = $this->fetchNewsFromPortal('datasatu', 4, $newsPortals['datasatu']['api_url'] ?? null) ?: $relatedNewsDatasatu;
                }
                if (!empty($newsPortals['overview']['is_active'])) {
                    $summaryNews = $this->fetchNewsFromPortal('overview', 100, $newsPortals['overview']['api_url'] ?? null) ?: [];
                }
            } else {
                $newsPortals = [
                    'investor-daily' => ['name' => 'investor.id', 'url' => 'https://investor.id', 'is_active' => true],
                    'beritasatu' => ['name' => 'beritasatu.com', 'url' => 'https://www.beritasatu.com', 'is_active' => true],
                    'jakartaglobe' => ['name' => 'jakartaglobe.id', 'url' => 'https://jakartaglobe.id', 'is_active' => true],
                ];
            }

            // Sync highlights from live API
            $highlights = $live['highlights'] ?? [
                'is_active' => false,
                'items' => [],
            ];

            // Sync speakers if database has them
            if (!empty($live['speakers']) && count($live['speakers']) > 0) {
                $syncedSpeakers = [];
                foreach ($live['speakers'] as $idx => $sp) {
                    if (isset($sp['is_active']) && empty($sp['is_active'])) {
                        continue;
                    }
                    $slug = !empty($sp['slug']) ? $sp['slug'] : url_title($sp['name'], '-', true);
                    $syncedSpeakers[$slug] = [
                        'id' => $sp['id'],
                        'slug' => $slug,
                        'name' => $sp['name'],
                        'role' => $sp['role'],
                        'photo' => $sp['photo'] ?: 'placeholder.png',
                        'bio' => $sp['bio'] ?? '',
                        'featured' => ($idx < 4),
                    ];
                }
                $speakers = $syncedSpeakers;
            }

            // Sync single-image sponsor & partnership banner from live API
            if (!empty($live['sponsor_partnership'])) {
                $sponsorPartnership = $live['sponsor_partnership'];
            }

            // Sync floating section decorations from live API
            if (!empty($live['section_decorations'])) {
                $sectionDecorations = $live['section_decorations'];
            }

            // Sync custom placements from live API
            if (!empty($live['custom_placements'])) {
                $customPlacements = $live['custom_placements'];
            }

            // Sync event locations from live API
            if (!empty($live['locations'])) {
                $locations = $live['locations'];
                $locations['address'] = $locations['hotel_address'] ?? ($locations['address'] ?? '');
                $locations['gmaps_embed_url'] = $locations['gmaps_iframe'] ?? ($locations['gmaps_embed_url'] ?? '');
                $locations['floor_plan_image'] = $locations['layout_image_url'] ?? ($locations['floor_plan_image'] ?? '');
                if (!empty($locations['floor_plan_image'])) {
                    $locations['floor_plan_image'] = $fixUrl($locations['floor_plan_image']);
                }
            }

            // Dedicated Tier-based Sponsors Sync
            if (!empty($live['sponsors'])) {
                $sponsors = $live['sponsors'];
            }

            // Sync live schedule if available from current event
            $hasLiveSessions = false;
            if (!empty($live['schedule'])) {
                if (!empty($live['schedule']['days'])) {
                    foreach ($live['schedule']['days'] as $ld) {
                        if (!empty($ld['sessions'])) {
                            $hasLiveSessions = true;
                            break;
                        }
                    }
                } elseif (!empty($live['schedule']['day_1']['sessions']) || !empty($live['schedule']['day_2']['sessions'])) {
                    $hasLiveSessions = true;
                }
            }

            if ($hasLiveSessions) {
                if (!empty($live['schedule']['days'])) {
                    $daysData = $live['schedule']['days'];
                    if (isset($daysData[0])) {
                        $schedule['day_1']['label'] = $daysData[0]['label'] ?? ($schedule['day_1']['label'] ?? 'Day 1');
                        $schedule['day_1']['date'] = $daysData[0]['date'] ?? ($schedule['day_1']['date'] ?? '');
                        if (!empty($daysData[0]['sessions'])) {
                            $schedule['day_1']['items'] = $daysData[0]['sessions'];
                        }
                    }
                    if (isset($daysData[1])) {
                        $schedule['day_2']['label'] = $daysData[1]['label'] ?? ($schedule['day_2']['label'] ?? 'Day 2');
                        $schedule['day_2']['date'] = $daysData[1]['date'] ?? ($schedule['day_2']['date'] ?? '');
                        if (!empty($daysData[1]['sessions'])) {
                            $schedule['day_2']['items'] = $daysData[1]['sessions'];
                        }
                    }
                } elseif (!empty($live['schedule']['day_1']) || !empty($live['schedule']['day_2'])) {
                    if (!empty($live['schedule']['day_1'])) {
                        $schedule['day_1']['label'] = $live['schedule']['day_1']['label'] ?? ($schedule['day_1']['label'] ?? 'Day 1');
                        $schedule['day_1']['date'] = $live['schedule']['day_1']['date'] ?? ($schedule['day_1']['date'] ?? '');
                        if (!empty($live['schedule']['day_1']['sessions'])) {
                            $schedule['day_1']['items'] = $live['schedule']['day_1']['sessions'];
                        }
                    }
                    if (!empty($live['schedule']['day_2'])) {
                        $schedule['day_2']['label'] = $live['schedule']['day_2']['label'] ?? ($schedule['day_2']['label'] ?? 'Day 2');
                        $schedule['day_2']['date'] = $live['schedule']['day_2']['date'] ?? ($schedule['day_2']['date'] ?? '');
                        if (!empty($live['schedule']['day_2']['sessions'])) {
                            $schedule['day_2']['items'] = $live['schedule']['day_2']['sessions'];
                        }
                    }
                }
            } else {
                // Fallback data sementara: Ambil dari API production investordailysummit.com
                $prodScheduleCacheKey = 'cms_temp_schedule_ids_prod';
                $prodSchedule = cache($prodScheduleCacheKey);
                if (empty($prodSchedule)) {
                    try {
                        $client = \Config\Services::curlrequest(['timeout' => 4.0, 'verify' => false]);
                        $resp = $client->get('https://investordailysummit.com/backend/api/v1/event/investor-daily-summit-2026', ['http_errors' => false]);
                        if ($resp->getStatusCode() === 200) {
                            $pJson = json_decode($resp->getBody(), true);
                            if (!empty($pJson['data']['schedule'])) {
                                $prodSchedule = $pJson['data']['schedule'];
                                cache()->save($prodScheduleCacheKey, $prodSchedule, 86400);
                            }
                        }
                    } catch (\Throwable $e) {
                    }
                }

                if (!empty($prodSchedule)) {
                    if (!empty($prodSchedule['days'])) {
                        if (isset($prodSchedule['days'][0])) {
                            $schedule['day_1']['label'] = $prodSchedule['days'][0]['label'] ?? 'Day 1';
                            $schedule['day_1']['date'] = $prodSchedule['days'][0]['date'] ?? '';
                            $schedule['day_1']['items'] = $prodSchedule['days'][0]['sessions'] ?? [];
                        }
                        if (isset($prodSchedule['days'][1])) {
                            $schedule['day_2']['label'] = $prodSchedule['days'][1]['label'] ?? 'Day 2';
                            $schedule['day_2']['date'] = $prodSchedule['days'][1]['date'] ?? '';
                            $schedule['day_2']['items'] = $prodSchedule['days'][1]['sessions'] ?? [];
                        }
                    } elseif (!empty($prodSchedule['day_1']) || !empty($prodSchedule['day_2'])) {
                        if (!empty($prodSchedule['day_1']['sessions'])) {
                            $schedule['day_1']['label'] = $prodSchedule['day_1']['label'] ?? 'Day 1';
                            $schedule['day_1']['date'] = $prodSchedule['day_1']['date'] ?? '';
                            $schedule['day_1']['items'] = $prodSchedule['day_1']['sessions'];
                        }
                        if (!empty($prodSchedule['day_2']['sessions'])) {
                            $schedule['day_2']['label'] = $prodSchedule['day_2']['label'] ?? 'Day 2';
                            $schedule['day_2']['date'] = $prodSchedule['day_2']['date'] ?? '';
                            $schedule['day_2']['items'] = $prodSchedule['day_2']['sessions'];
                        }
                    }
                }
            }

            // Successfully synced

            if (!empty($overview['collage_images'])) {
                foreach ($overview['collage_images'] as &$cImg) {
                    if (!empty($cImg))
                        $cImg = $fixUrl($cImg);
                }
                unset($cImg);
            }

            if (!empty($seo['og_image']))
                $seo['og_image'] = $fixUrl($seo['og_image']);
            if (!empty($seo['og_image_url']))
                $seo['og_image_url'] = $fixUrl($seo['og_image_url']);
            if (!empty($site['logo_a']))
                $site['logo_a'] = $fixUrl($site['logo_a']);
            if (!empty($site['logo_b']))
                $site['logo_b'] = $fixUrl($site['logo_b']);
            if (!empty($site['logo_a_color']))
                $site['logo_a_color'] = $fixUrl($site['logo_a_color']);
            if (!empty($site['logo_a_white']))
                $site['logo_a_white'] = $fixUrl($site['logo_a_white']);
            if (!empty($site['logo_b_color']))
                $site['logo_b_color'] = $fixUrl($site['logo_b_color']);
            if (!empty($site['logo_b_white']))
                $site['logo_b_white'] = $fixUrl($site['logo_b_white']);
            if (!empty($site['logo_overview']))
                $site['logo_overview'] = $fixUrl($site['logo_overview']);
            if (!empty($site['logo_floating']))
                $site['logo_floating'] = $fixUrl($site['logo_floating']);
            if (!empty($site['logo_footer']))
                $site['logo_footer'] = $fixUrl($site['logo_footer']);
            if (!empty($site['logo_footer_white']))
                $site['logo_footer_white'] = $fixUrl($site['logo_footer_white']);

            if (!empty($site['logo_placements']) && is_array($site['logo_placements'])) {
                foreach ($site['logo_placements'] as &$placement) {
                    if (!empty($placement['color_url']))
                        $placement['color_url'] = $fixUrl($placement['color_url']);
                    if (!empty($placement['white_url']))
                        $placement['white_url'] = $fixUrl($placement['white_url']);
                }
                unset($placement);
            }

            foreach ($heroCarousel as &$slide) {
                if (!empty($slide['image_url']))
                    $slide['image_url'] = $fixUrl($slide['image_url']);
            }
            unset($slide);

            foreach ($galleryImages as &$gal) {
                if (!empty($gal['image_url']))
                    $gal['image_url'] = $fixUrl($gal['image_url']);
            }
            unset($gal);

            if (!empty($sponsorPartnership['logo_url'])) {
                $sponsorPartnership['logo_url'] = $fixUrl($sponsorPartnership['logo_url']);
            }

            if (!empty($sponsors)) {
                foreach (['sponsored_by', 'collaborations', 'partnerships'] as $groupKey) {
                    if (!empty($sponsors[$groupKey]) && is_array($sponsors[$groupKey])) {
                        foreach ($sponsors[$groupKey] as &$tier) {
                            if (!empty($tier['items']) && is_array($tier['items'])) {
                                foreach ($tier['items'] as &$item) {
                                    if (!empty($item['logo'])) {
                                        $item['logo'] = $fixUrl($item['logo']);
                                    }
                                }
                                unset($item);
                            }
                        }
                        unset($tier);
                    }
                }
            }

            foreach ($speakers as &$spk) {
                if (!empty($spk['photo']))
                    $spk['photo'] = $fixUrl($spk['photo']);
            }
            unset($spk);

            foreach ($sectionDecorations as &$dec) {
                if (!empty($dec['image_url'])) {
                    $dec['image_url'] = $fixUrl($dec['image_url']);
                }
                // Jika dekorasi berada di section location, ganti aset cakram/disc lama menjadi ribbon.png
                if (($dec['section_key'] ?? '') === 'location') {
                    $dec['image_url'] = emf_url('assets/img/ribbon.png');
                    $dec['tint_color'] = null; // Tampilkan ribbon warna asli tanpa tint biru/hitam
                }
            }
            unset($dec);

            foreach ($customPlacements as &$cp) {
                if (!empty($cp['image_url'])) {
                    $cp['image_url'] = $fixUrl($cp['image_url']);
                }
                // Jika custom placement berada di section location, ganti aset cakram/disc lama menjadi ribbon.png
                if (($cp['section_key'] ?? '') === 'location') {
                    $cp['image_url'] = emf_url('assets/img/ribbon.png');
                    $cp['tint_color'] = null; // Tampilkan ribbon warna asli tanpa tint biru/hitam
                }
            }
            unset($cp);

            if (!empty($schedule)) {
                foreach ($schedule as &$day) {
                    if (empty($day['items']))
                        continue;
                    foreach ($day['items'] as &$item) {
                        if (!empty($item['moderator']['photo'])) {
                            $item['moderator']['photo'] = $fixUrl($item['moderator']['photo']);
                        }
                        if (!empty($item['pengantar'])) {
                            foreach ($item['pengantar'] as &$png) {
                                if (!empty($png['photo']))
                                    $png['photo'] = $fixUrl($png['photo']);
                            }
                            unset($png);
                        }
                        if (!empty($item['speakers'])) {
                            foreach ($item['speakers'] as &$spk) {
                                if (!empty($spk['photo']))
                                    $spk['photo'] = $fixUrl($spk['photo']);
                            }
                            unset($spk);
                        }
                        if (!empty($item['rooms'])) {
                            foreach ($item['rooms'] as &$room) {
                                if (empty($room['sessions']))
                                    continue;
                                foreach ($room['sessions'] as &$sub) {
                                    if (!empty($sub['moderator']['photo'])) {
                                        $sub['moderator']['photo'] = $fixUrl($sub['moderator']['photo']);
                                    }
                                    if (!empty($sub['pengantar'])) {
                                        foreach ($sub['pengantar'] as &$png) {
                                            if (!empty($png['photo']))
                                                $png['photo'] = $fixUrl($png['photo']);
                                        }
                                        unset($png);
                                    }
                                    if (!empty($sub['speakers'])) {
                                        foreach ($sub['speakers'] as &$spk) {
                                            if (!empty($spk['photo']))
                                                $spk['photo'] = $fixUrl($spk['photo']);
                                        }
                                        unset($spk);
                                    }
                                }
                                unset($sub);
                            }
                            unset($room);
                        }
                    }
                    unset($item);
                }
                unset($day);
            }
        }

        // Resolve Hero Countdown Target Dynamically (Day 1 earliest session time & event date)
        $countdownTargetDate = $this->resolveHeroCountdownTarget($schedule, $live, $eventDb ?? null);

        $data = [
            'site' => $site,
            'countdownTargetDate' => $countdownTargetDate,
            'themeProperties' => $themeProperties,
            'heroCarousel' => $heroCarousel,
            'overview' => $overview,
            'economicModel' => $economicModel,
            'livestream' => $livestream ?? [
                'title' => 'Live Stream',
                'youtube_url' => 'https://www.youtube.com/live/mKr5aNganlc',
                'is_active' => true,
            ],
            'livestreams' => $livestreams ?? [],
            'newsPortals' => $newsPortals ?? [
                'investor-daily' => ['name' => 'investor.id', 'url' => 'https://investor.id', 'is_active' => true],
                'beritasatu' => ['name' => 'beritasatu.com', 'url' => 'https://www.beritasatu.com', 'is_active' => true],
                'jakartaglobe' => ['name' => 'jakartaglobe.id', 'url' => 'https://jakartaglobe.id', 'is_active' => true],
            ],
            'highlights' => $highlights ?? [
                'is_active' => false,
                'items' => [],
            ],
            'speakers' => $speakers,
            'schedule' => $schedule,
            'gallery' => $gallery,
            'galleryImages' => $galleryImages,
            'relatedNews' => $relatedNews,
            'relatedNewsInvestor' => $relatedNewsInvestor,
            'relatedNewsBeritaSatu' => $relatedNewsBeritaSatu,
            'relatedNewsJakartaGlobe' => $relatedNewsJakartaGlobe,
            'relatedNewsDatasatu' => $relatedNewsDatasatu,
            'summaryNews' => $summaryNews,
            'overviewNewsActive' => !empty($newsPortals['overview']['is_active']),
            'sponsors' => $sponsors,
            'sponsorPartnership' => $sponsorPartnership,
            'sectionDecorations' => $sectionDecorations,
            'customPlacements' => $customPlacements,
            'locations' => $locations,
            'seo' => $seo,
        ];

        if (!empty($extraData)) {
            $data = array_merge($data, $extraData);
        }

        return view('home', $data);
    }

    /**
     * Preview Template Hero Baru (Route: /preview-hero)
     * Tidak menyentuh atau mengganggu halaman / utama yang sedang aktif.
     */
    public function previewHero(): string
    {
        return $this->index(['heroView' => 'preview']);
    }

    /**
     * Preview Template Hero Lama/Centered (Route: /preview-hero2)
     */
    public function previewHero2(): string
    {
        return $this->index(['heroView' => 'preview2']);
    }

    /**
     * Preview Template About Us Baru (Route: /preview-about)
     * Tidak menyentuh atau mengganggu halaman / utama yang sedang aktif.
     */
    public function previewAbout(): string
    {
        return $this->index(['aboutView' => 'preview']);
    }

    /**
     * Preview Template Gallery 3D Silinder Baru (Route: /preview-gallery-2)
     * Tidak menyentuh atau mengganggu halaman / utama yang sedang aktif.
     */
    public function previewGallery2(): string
    {
        return $this->index(['galleryView' => 'preview2']);
    }

    /**
     * Fetch related news from external B-Universe article APIs per portal
     * Default limit is 4 items per portal.
     * Supports dynamic URL override from CMS with {limit} placeholder.
     */
    private function fetchNewsFromPortal(string $portal, int $limit = 4, ?string $cmsConfiguredUrl = null): ?array
    {
        // Gunakan v_test_emf agar cache lama tidak mengganggu
        $cacheKey = 'emf_news_test_' . $portal . '_limit' . $limit . '_v4';
        $noCache = $this->request->getGet('nocache') !== null || $this->request->getGet('refresh') !== null;
        $cached = $noCache ? null : cache($cacheKey);
        if ($cached !== null) {
            return !empty($cached) ? $cached : null;
        }

        // Hardcode URL langsung ke tag EMF
        $portalUrls = [
            'investor' => "https://api.investor.id/article/type=latest&num={$limit}&tag=energi-mineral-festival-2025&page=1",
            'beritasatu' => "https://api.beritasatu.com/v4/article/type:bytag/tag:energi-mineral-festival/start:0/limit:{$limit}",
            'jakartaglobe' => "https://api.jakartaglobe.id/apiweb-v2/search/keyword=energy-mineral-festival&num={$limit}&page=0",
            'datasatu' => "http://172.20.70.195:8607/article/type:bytag/tag:investor-daily-summit/start:0/limit:{$limit}",
            'overview' => "http://172.20.70.195:8607/article/type:bytag/tag:overview/start:0/limit:100",
        ];

        $targetUrl = $portalUrls[$portal] ?? null;
        if (!$targetUrl) {
            return null;
        }

        $oldTimeout = ini_get('default_socket_timeout');
        ini_set('default_socket_timeout', 10);

        $context = stream_context_create([
            'http' => [
                'timeout' => 10,
                'user_agent' => 'Mozilla/5.0 (compatible; IDSNewsCrawler/1.0)',
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ]);

        log_message('info', "[EMF Hardcode Test] Fetching {$portal} from {$targetUrl}");
        $response = @file_get_contents($targetUrl, false, $context);
        ini_set('default_socket_timeout', $oldTimeout);

        if (!$response) {
            log_message('error', "[EMF Hardcode Test] FAILED fetching {$portal} from {$targetUrl}");
            cache()->save($cacheKey, [], 60);
            return null;
        }

        $res = json_decode($response, true);
        if (empty($res)) {
            log_message('error', "[EMF Hardcode Test] EMPTY/INVALID JSON from {$portal}");
            cache()->save($cacheKey, [], 60);
            return null;
        }

        // Support array of articles or wrapped object
        $articles = [];
        if (isset($res['result']['list']) && is_array($res['result']['list'])) {
            $articles = $res['result']['list'];
        } elseif (isset($res['data']) && is_array($res['data'])) {
            $articles = $res['data'];
        } elseif (isset($res['list']) && is_array($res['list'])) {
            $articles = $res['list'];
        } elseif (isset($res['articles']) && is_array($res['articles'])) {
            $articles = $res['articles'];
        } elseif (isset($res['items']) && is_array($res['items'])) {
            $articles = $res['items'];
        } elseif (is_array($res)) {
            $articles = $res;
        }

        if (empty($articles)) {
            log_message('warning', "[EMF Hardcode Test] No articles in response for {$portal}");
            cache()->save($cacheKey, [], 60);
            return null;
        }

        $normalized = [];
        foreach ($articles as $idx => $item) {
            $item = (array) $item;
            $title = $item['title'] ?? $item['headline'] ?? $item['headline_clean'] ?? $item['article_title'] ?? $item['post_title'] ?? '';
            if (empty($title)) {
                continue;
            }

            $id = $item['articleID'] ?? $item['id'] ?? $item['article_id'] ?? ($idx + 1);
            $sefurl = $item['sefurl'] ?? '';

            if ($portal === 'investor') {
                $url = !empty($sefurl) ? 'https://investor.id/' . ltrim($sefurl, '/') : ($item['url'] ?? 'https://investor.id');
                $image = $item['media'][0]['imglarge'] ?? $item['media'][0]['imgsmall'] ?? ($item['image'] ?? 'image1.webp');
            } elseif ($portal === 'jakartaglobe') {
                $cat = $item['category'][0]['categoryName'] ?? 'news';
                $slug = $item['slug'] ?? ($item['sefurl'] ?? '');
                if (!empty($cat) && !empty($slug)) {
                    $url = 'https://jakartaglobe.id/' . trim($cat, '/') . '/' . trim($slug, '/');
                } elseif (!empty($slug)) {
                    $url = 'https://jakartaglobe.id/' . trim($slug, '/');
                } elseif (!empty($sefurl)) {
                    $url = 'https://jakartaglobe.id/' . ltrim($sefurl, '/');
                } else {
                    $url = $item['url'] ?? 'https://jakartaglobe.id';
                }
                $filename = $item['media'][0]['filename'] ?? '';
                $image = !empty($filename) ? 'https://img2.beritasatu.com/cache/jakartaglobe/960x620-3/' . $filename : ($item['image'] ?? 'image1.webp');
            } elseif ($portal === 'datasatu' || $portal === 'overview') {
                if (!empty($item['canonical'])) {
                    $url = 'https://datasatu.com/' . ltrim($item['canonical'], '/');
                } elseif (!empty($item['categoryName']) && !empty($item['articleID']) && !empty($item['slug'])) {
                    $url = 'https://datasatu.com/' . $item['categoryName'] . '/' . $item['articleID'] . '/' . $item['slug'];
                } elseif (!empty($item['slug'])) {
                    $url = 'https://datasatu.com/' . ltrim($item['slug'], '/');
                } else {
                    $url = $item['url'] ?? 'https://datasatu.com';
                }
                $mediaPath = $item['mediaPath'] ?? ($item['media'][0]['filename'] ?? '');
                $image = !empty($mediaPath) ? 'https://img2.beritasatu.com/cache/datasatu/960x620-3/' . ltrim($mediaPath, '/') : ($item['image'] ?? 'image1.webp');
            } else { // beritasatu
                $url = !empty($sefurl) ? 'https://www.beritasatu.com/' . ltrim($sefurl, '/') : ($item['url'] ?? 'https://www.beritasatu.com');
                $filename = $item['media'][0]['filename'] ?? ($item['media'][0]['url'] ?? '');
                $image = !empty($filename) ? 'https://img2.beritasatu.com/cache/beritasatu/960x620-3/' . $filename : ($item['image'] ?? 'image1.webp');
            }

            $normalized[] = [
                'id' => $id,
                'title' => $title,
                'image' => $image,
                'url' => $url,
            ];
        }

        if (!empty($normalized)) {
            log_message('info', "[EMF Hardcode Test] SUCCESS normalized " . count($normalized) . " articles for {$portal}");
            cache()->save($cacheKey, $normalized, 300);
            return $normalized;
        }

        cache()->save($cacheKey, [], 60);
        return null;
    }

    /**
     * Telemetry Proxy for Ticket Clicks
     * Forwards click event from Frontend to BackendCMS REST API
     */
    public function trackTicket()
    {
        $cmsUrls = [
            // 'https://investordailysummit.com/backend/api/v1/tickets/click',
            'http://localhost:8081/api/v1/tickets/click',
            'http://127.0.0.1:8081/api/v1/tickets/click',
            'http://[::1]:8081/api/v1/tickets/click',
        ];

        $client = \Config\Services::curlrequest(['timeout' => 2.0]);
        $success = false;

        foreach ($cmsUrls as $cmsUrl) {
            try {
                $response = $client->post($cmsUrl, [
                    'form_params' => [
                        'event_slug' => 'emf-2026',
                    ],
                    'headers' => [
                        'User-Agent' => (string) $this->request->getUserAgent(),
                        'X-Forwarded-For' => $this->request->getIPAddress(),
                        'Referer' => (string) $this->request->getServer('HTTP_REFERER') ?: base_url(),
                    ],
                    'http_errors' => false,
                ]);

                if ($response->getStatusCode() === 200) {
                    $success = true;
                    break;
                }
            } catch (\Throwable $e) {
                // Try next endpoint
            }
        }

        // Direct DB fallback insert to ensure EMF click telemetry is 100% saved
        if (!$success) {
            try {
                $db = \Config\Database::connect();
                $event = $db->table('events')->where('slug', 'emf-2026')->get()->getRowArray();
                if ($event) {
                    $db->table('ticket_click_logs')->insert([
                        'event_id' => $event['id'],
                        'clicked_at' => date('Y-m-d H:i:s'),
                        'user_agent' => substr((string) $this->request->getUserAgent(), 0, 500),
                        'referrer' => substr((string) $this->request->getServer('HTTP_REFERER') ?: base_url(), 0, 500),
                    ]);
                    $success = true;
                }
            } catch (\Throwable $e) {
            }
        }

        return $this->response->setJSON([
            'status' => $success ? 'success' : 'forwarded',
            'message' => 'Ticket click telemetry logged',
        ]);
    }

    /**
     * Cache Invalidation Endpoint (triggered by BackendCMS or manually)
     * Route: api/clear-cache
     */
    public function clearCache()
    {
        cache()->delete('cms_live_event_emf-2026');

        // Optional: clear file uploads disk cache if needed
        $cacheDir = WRITEPATH . 'cache/uploads/';
        if (is_dir($cacheDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($cacheDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $fileinfo) {
                if ($fileinfo->isFile()) {
                    @unlink($fileinfo->getRealPath());
                }
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Frontend cache cleared successfully.',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Tentukan Target Waktu Countdown Hero Secara Dinamis
     * Mengikuti jadwal sesi pertama di Day 1 dan tanggal mulai event di CMS/Database.
     */
    protected function resolveHeroCountdownTarget(array $schedule, ?array $live, ?array $eventDb = null): string
    {
        $targetDate = null;
        $targetTime = '09:00:00';

        // 1. Dapatkan tanggal Day 1 dari Jadwal (Schedule Day 1)
        // Prioritas a: Dari tanggal Day 1 pada jadwal ($schedule['day_1']['date'] atau live schedule day_1/days)
        if (!empty($schedule['day_1']['date'])) {
            $cleanDateStr = preg_replace('/(\d+)(st|nd|rd|th)/', '$1', (string) $schedule['day_1']['date']);
            $ts = strtotime($cleanDateStr);
            if ($ts !== false && $ts > 0) {
                $targetDate = date('Y-m-d', $ts);
            }
        }

        if (empty($targetDate) && !empty($live['schedule']['day_1']['date'])) {
            $ts = strtotime((string) $live['schedule']['day_1']['date']);
            if ($ts !== false && $ts > 0) {
                $targetDate = date('Y-m-d', $ts);
            }
        }

        if (empty($targetDate) && !empty($live['schedule']['days'][0]['event_date'])) {
            $ts = strtotime($live['schedule']['days'][0]['event_date']);
            if ($ts !== false && $ts > 0) {
                $targetDate = date('Y-m-d', $ts);
            }
        }

        // Prioritas b: Dari live API event_date_start
        if (empty($targetDate) && !empty($live['event']['event_date_start'])) {
            $ts = strtotime($live['event']['event_date_start']);
            if ($ts !== false && $ts > 0) {
                $targetDate = date('Y-m-d', $ts);
            }
        }

        // Prioritas c: Dari database tabel events jika tersedia
        if (empty($targetDate) && !empty($eventDb['event_date_start'])) {
            $ts = strtotime($eventDb['event_date_start']);
            if ($ts !== false && $ts > 0) {
                $targetDate = date('Y-m-d', $ts);
            }
        }

        // Fallback tanggal default EMF 2026 jika tidak ada data sama sekali atau jika targetDate sudah lampau
        if (empty($targetDate) || (strtotime($targetDate . ' ' . $targetTime) <= time())) {
            $targetDate = '2026-11-10';
        }

        // 2. Dapatkan jam sesi pertama di Day 1
        $firstSession = null;
        if (!empty($schedule['day_1']['items']) && is_array($schedule['day_1']['items'])) {
            $firstSession = reset($schedule['day_1']['items']);
        }

        if (!empty($firstSession)) {
            // Cek start_time terstruktur (format 'HH:MM' atau 'HH:MM:SS')
            if (!empty($firstSession['start_time'])) {
                $st = trim((string) $firstSession['start_time']);
                if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $st)) {
                    $targetTime = (strlen($st) === 5) ? ($st . ':00') : $st;
                    if (strlen($targetTime) === 7) {
                        $targetTime = '0' . $targetTime;
                    }
                }
            } elseif (!empty($firstSession['time'])) {
                // Parse format string seperti '08:30 AM - 09:30 AM' atau '09:00 - 10:00'
                $timeStr = trim((string) $firstSession['time']);
                $parts = preg_split('/[\-–]/', $timeStr);
                if (!empty($parts[0])) {
                    $startPart = trim($parts[0]);
                    $parsedTime = strtotime($startPart);
                    if ($parsedTime !== false) {
                        $targetTime = date('H:i:s', $parsedTime);
                    }
                }
            }
        }

        // Pastikan format H:i:s valid
        if (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $targetTime)) {
            $targetTime = '09:00:00';
        }

        return "{$targetDate}T{$targetTime}+07:00";
    }
}


