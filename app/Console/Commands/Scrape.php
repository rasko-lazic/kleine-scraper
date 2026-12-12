<?php

namespace App\Console\Commands;

use App\Mail\ClassifiedAlert;
use App\Models\Classified;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Symfony\Component\BrowserKit\HttpBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\HttpClient;
use App\Mail\ClassifiedUpdate;
use Illuminate\Support\Facades\Mail;

class Scrape extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'scrape';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Scrapes the latest batch of classifieds and pushes it to database';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $blacklistedGames = ["SET", "Ra", "IKI", "ito", "Oak", "Azul", "Bus", "PUSH"];

        $aliases = [
            "Imperium",
            "Dawnfall",
            "Undaunted",
            "Battlecon",
            "The Bad Karmas",
            "Primal",
            "Beowulf",
            "Capital Lux",
            "Slay the Spire",
            "Quartermaster General",
            "Sniper Elite",
            "Project Elite",
            "Death May Die",
            "Oathsworn",
            "Arkham Horror",
            "Caverna",
            "Long Shot",
            "KDM",
            "Kingdom Death",
            "7 Wonders",
            "Second Dawn",
            "Empyreal",
            "Orleans",
            "Robinson Crusoe",
            "Successors",
            "Winds of Galecrest",
            "Mind MGMT",
            "Brass",
            "Zombicide",
            "Radiant",
            "War for Arrakis",
            "Sentinels of the Multiverse",
            "Hegemony",
            "Through the Ages",
            "SETI",
            "Set a Watch",
            "Dorfromantik",
            "Dead of Winter",
            "Curse of the Last Emperor",
            "Heroes of Waterdeep",
            "This War of Mine",
            "Tidal Blades",
            "Tainted Grail",
            "Twilight Imperium",
            "Aeon Trespass",
            "Kemet",
            "Camel Up",
            "The Lesser Houses",
            "Blood Rage",
            "Tsukuyumi",
            "Keep the Heroes Out",
            "Fateforge",
            "Unlock",
            "Orleans",
        ];

        // BoardGameGeek serves its collection pages behind a Cloudflare challenge (403) and
        // its XML API answers 401, so the wishlist is hardcoded until we have a way back in.
        $wishlist = [
            "BraveRats",
            "High Society",
            "Chronicles of Crime",
            "Spirit Island",
            "The Initiative",
            "Leviathan Wilds",
            "Earthborne Rangers",
            "Mansions of Madness: Second Edition",
            "Sherlock Holmes Consulting Detective: The Thames Murders & Other Cases",
            "Zoo Vadis",
            "The 7th Citadel",
            "The King's Dilemma",
            "Sniper Elite: The Board Game",
            "Burgle Bros.",
            "Kabuto Sumo",
            "Slay the Spire: The Board Game",
            "Sidereal Confluence",
            "My Island",
            "Wits & Wagers",
            "Stars of Akarios",
            "Project: ELITE",
            "Cthulhu: Death May Die",
            "Lacuna",
            "Dice Throne",
            "Arkham Horror: The Card Game (Revised Core Set)",
            "Scythe",
            "Aeon's End: Legacy",
            "Caverna: The Cave Farmers",
            "Agricola",
            "Long Shot: The Dice Game",
            "Assault on Doomrock: Ultimate Edition – Roguelike Expansion",
            "Medical Mysteries: NYC Emergency Room",
            "Hitster",
            "Oath",
            "Nemesis: Lockdown",
            "Primal: The Awakening",
            "Kingdom Death: Monster",
            "7 Wonders (Second Edition): Leaders",
            "Eclipse: Second Dawn for the Galaxy",
            "Gaia Project",
            "Age of Innovation",
            "Empyreal: Spells & Steam",
            "Cartographers",
            "Switch & Signal",
            "Harmonies",
            "City of Six Moons",
            "Flip 7",
            "1846: The Race for the Midwest",
            "Shikoku 1889",
            "1830: Railways & Robber Barons",
            "Crokinole",
            "Tigris & Euphrates",
            "Voidfall",
            "Schotten Totten",
            "Phantom Ink",
            "The Grizzled",
            "El Grande",
            "Orléans: Big Box",
            "Aeon's End",
            "Mage Knight Board Game",
            "Too Many Bones",
            "PUSH",
            "Las Vegas Royale",
            "Air, Land, & Sea",
            "Risk Legacy",
            "Robinson Crusoe: Adventures on the Cursed Island",
            "Set a Watch: Doomed Run",
            "Nine Tiles Panic",
            "Startups",
            "The Same Game",
            "Food Chain Magnate",
            "Successors (Fourth Edition)",
            "Tokyo Highway: Rainbow City",
            "Fall of Rome",
            "Root",
            "It's a Wonderful World",
            "Welcome to the Moon",
            "The Fox in the Forest Duet",
            "7 Wonders Duel",
            "Paint the Roses",
            "Splendor Duel",
            "Barrage",
            "Rhino Hero",
            "Jungle Speed",
            "Marshmallow Test",
            "Libertalia: Winds of Galecrest",
            "Mind MGMT: The Psychic Espionage “Game.”",
            "Terraforming Mars",
            "Undaunted: Stalingrad",
            "Foundations of Rome",
            "Space Cadets",
            "Trailblazers",
            "Don't L.L.A.M.A. Dice",
            "Modern Art",
            "Yellow & Yangtze",
            "Catch the Moon",
            "Dominion",
            "Brass: Birmingham",
            "The Search for Planet X",
            "Azul",
            "Perspectives",
            "Stone Age",
            "Detective: A Modern Crime Board Game",
            "Pandemic: On the Brink",
            "A Feast for Odin",
            "Cockroach Poker",
            "Puerto Rico",
            "Zombicide: 2nd Edition",
            "Zombicide: Black Plague",
            "Medici",
            "Nekojima",
            "Pavlov's House",
            "Soldiers in Postmen's Uniforms",
            "Nucleum",
            "Blood Rage",
            "Foundations of Metropolis",
            "Race to the Raft",
            "Imperial 2030",
            "Nidavellir",
            "Imperium: Legends",
            "Rallyman: DIRT",
            "Quartermaster General WW2: 2nd Edition",
            "Imperium: The Contention",
            "Shadows over Camelot",
            "Jekyll & Hyde vs Scotland Yard",
            "Lords of Waterdeep",
            "Planet Unknown",
            "Radiant: Offline Battle Arena",
            "Castle Itter: The Strangest Battle of WWII",
            "Dune: War for Arrakis",
            "Sentinels of the Multiverse: Definitive Edition",
            "Hegemony: Lead Your Class to Victory",
            "Anachrony",
            "Power Grid",
            "SETI: Search for Extraterrestrial Intelligence",
            "Furnace",
            "Tragedy Looper",
            "Whale Riders",
            "The Red Cathedral",
            "On Mars",
            "The Key: Escape from Strongwall Prison",
            "Skytear Horde",
            "Turncoats",
            "Gatefall: Chapter One",
            "51st State: Master Set",
            "Innovation Ultimate",
            "Oak",
            "Marabunta",
            "Senji",
            "Black Forest",
            "Mythic Battles: Ragnarök",
            "BattleCON: Unleashed",
            "Beowulf: The Legend",
            "Capital Lux 2: Generations",
            "Ghost Blitz",
            "Wilmot's Warehouse",
            "The Quest for El Dorado",
            "Faiyum",
            "Space Alert",
            "Wabash Cannonball",
            "Behold: Rome",
            "Fromage",
            "Revive",
            "Ginkgopolis",
            "The Edge: Dawnfall",
            "The Defence of Procyon III",
            "Arkwright",
            "The White Castle",
            "Endeavor: Deep Sea",
            "Fast Forward: FORTRESS",
            "Black Rose Wars",
            "Windmill Valley",
            "Through Ice & Snow",
            "Iron Forest",
            "Aquatica",
            "Sankoré: The Pride of Mansa Musa",
            "The Elder Scrolls: Betrayal of the Second Era",
            "Nyctophobia",
            "Keyflower",
            "Ascending Empires: Zenith Edition",
            "Orléans",
            "KLASK",
            "Othello",
            "Rise & Fall",
            "Torres",
            "Earth Reborn",
            "Quacks",
            "Everdell",
            "Barony",
            "Veiled Fate",
            "Bitoku",
            "SET",
            "Ankh: Gods of Egypt",
            "Set a Watch: Swords of the Coin",
            "No Thanks!",
            "Vaalbara",
            "Dutch Resistance: Orange Shall Overcome!",
            "Knarr",
            "Dorfromantik: The Board Game",
            "Bus",
            "Dead of Winter: A Crossroads Game",
            "Charioteer",
            "Kites",
            "Escape from the Aliens in Outer Space",
            "For Science!",
            "Mechs vs. Minions",
            "Fliptown",
            "Clans of Caledonia",
            "Blitzkrieg!: World War Two in 20 Minutes",
            "Hissy Fit",
            "Darwin's Journey",
            "Arborea",
            "Schadenfreude",
            "Road Trippin",
            "ICECOOL",
            "General Orders: World War II",
            "For Sale",
            "Uprising: Curse of the Last Emperor",
            "Dungeons & Dragons: Dungeon Scrawlers – Heroes of Waterdeep",
            "Green Team Wins",
            "Junk Art",
            "Winner's Circle",
            "Survive: Escape from Atlantis!",
            "Almost Innocent",
            "Daybreak",
            "Wonderland's War",
            "Radlands",
            "Legacy of Dragonholt",
            "Dwellings of Eldervale",
            "Rolling Heights",
            "SEAL Team Flix",
            "Vengeance: Roll & Fight – Episode 1",
            "Ghost Adventure",
            "Forbidden Island",
            "This War of Mine: The Board Game",
            "Keep the Heroes Out!",
            "Tidal Blades 2: Rise of the Unfolders",
            "Tainted Grail: Kings of Ruin",
            "Sushi Go Party!",
            "Lifeboats",
            "Nemesis",
            "Twilight Imperium: Fourth Edition",
            "Raiders of the North Sea",
            "The 7th Continent",
            "Twilight Inscription",
            "Terrorscape",
            "Pulsar 2849",
            "Kinfire Delve: Vainglory's Grotto",
            "Aeon Trespass: Odyssey",
            "Defenders of the Wild",
            "Mists over Carcassonne",
            "TEAM3 GREEN",
            "The Resistance",
            "Kemet: Blood and Sand",
            "That Time You Killed Me",
            "Ethnos",
            "Descent: Legends of the Dark",
            "Fit to Print",
            "Camel Up (Second Edition)",
            "Cysmic",
            "Everything Ever",
            "Dȗhr: The Lesser Houses",
            "Tribune",
            "The Great Zimbabwe",
            "Shards of Infinity",
            "Regicide Legacy",
            "Blood Rage: Gods of Ásgard",
            "Blood Rage: Mystics of Midgard",
            "Nemesis: Aftermath",
            "Sorcerer City",
            "Sea Salt & Paper",
            "Andromeda's Edge",
            "Monster Hunter World: The Board Game",
            "Vagrantsong",
            "Beyond the Sun",
            "Infinity N3: Core Book",
            "Race for the Galaxy",
            "Race for the Galaxy: The Brink of War",
            "Resist!",
            "Judgement: Eternal Champions",
            "Tsukuyumi: Full Moon Down",
            "Wizards of the Grimoire",
            "51st State: Master Set – Allies",
            "Phantom Division",
            "Santorini: Riddle of the Sphinx",
            "Sail Legacy",
            "La Granja: Deluxe Master Set",
            "SCRAP",
            "Forbidden Stars",
            "The Bad Karmas and The Curse of the Zodiac",
            "Cosmic Encounter",
            "Corporate America",
            "Combat Commander: Europe",
            "Deep Rock Galactic: The Board Game",
            "Sakura Arms",
            "Res Arcana",
            "Spectral",
            "Fateforge: Chronicles of Kaan",
            "Kronologic: Paris 1920",
            "Autobahn",
            "Valka",
            "Iberian Gauge",
            "Warpgate",
            "The Voyages of Marco Polo",
            "Bargain Hunter",
            "Things in Rings",
            "The Lord of the Rings: Duel for Middle-earth",
            "EGO",
            "The Great Wall",
            "The LOOP",
            "D.E.I.: Divide et Impera",
            "Dogs of War",
            "Captain Flip",
            "Arcs",
            "Hallertau",
            "Faraway",
            "Cosmic Frog",
            "Gun It",
            "Terminus",
            "Specter Ops",
            "Web of Power",
            "Coloretto",
            "Mega Civilization",
            "Rebirth",
            "23 Knives",
            "Castles of Mad King Ludwig: Collector's Edition",
            "Scape Goat",
            "Blue Lagoon",
            "My City: Roll & Build",
            "Dead Reckoning",
            "Caylus",
            "The Old King's Crown",
            "Meltwater",
        ];

        $currentAdCount = Classified::count();
        Log::channel('scrape')->info('Started a new scrape.');
        $this->line('Started a new scrape.');
        $notifications = [];
        $browser = new HttpBrowser(HttpClient::create());

        try {
            $gameNames = array_diff($wishlist, $blacklistedGames);
            $gameNames = array_merge($gameNames, $aliases);
            $this->line('Wishlist loaded. Total game names: ' . count($gameNames));

            $pagesWithoutNewAds = 0;
            for ($i = 1; $i <= 50; $i++) {
                $this->line("Fetching Kleinanzeigen page $i...");
                $crawler = $browser->request('GET', "https://www.kleinanzeigen.de/s-spielzeug/gesellschaftsspiele/seite:$i/c23+spielzeug.art_s:gesellschaftsspiele");
                $adElements = $crawler->filter('article[data-adid]');
                if ($adElements->count() === 0) {
                    if ($i === 1) {
                        Mail::to('raskolazic@gmail.com')->send(new ClassifiedAlert('First page of ads is empty'));
                    }
                    $pageTitle = $crawler->filter('title')->count() > 0 ? $crawler->filter('title')->text() : '(no title)';
                    $articleCount = $crawler->filter('article')->count();
                    $firstArticleClass = $articleCount > 0 ? $crawler->filter('article')->first()->attr('class') : '(none)';
                    $msg = "Zero ads on page $i. Page title: \"$pageTitle\". <article> count: $articleCount. First <article> class: \"$firstArticleClass\".";
                    Log::channel('scrape')->info($msg);
                    $this->warn($msg);
                    continue;
                }

                $this->line("Page $i: found {$adElements->count()} ads.");
                $newAds = 0;
                $adElements->each(function (Crawler $node) use ($browser, $gameNames, &$notifications, &$newAds) {
                    $ad = new Classified();

                    $url = $node->filter('a')->link()->getUri();

                    if (Classified::where('url', $url)->exists()) return;


                    // The search page only has utility classes, so elements are found by structure:
                    // location and time sit next to their icons, the price is the block after the title.
                    $location = $node->filter('svg[data-title="locationOutline"] + span')->text('');
                    preg_match('/^(\d+)\s(.+)/', $location, $locationBreakdown);
                    $fullPrice = $node->filter('h3 ~ div p')->text('');
                    preg_match('/^([\d.]+)\s/', $fullPrice, $priceBreakdown);
                    $fullTime = $node->filter('svg[data-title="calendarOutline"] + span')->text('');
                    // Shown as "Heute, 18:34", "Gestern, 20:15" or "09.12.2026", in German local time.
                    $time = now('Europe/Berlin')->startOfDay();
                    if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})/', $fullTime, $dateBreakdown)) {
                        $time->setDate((int) $dateBreakdown[3], (int) $dateBreakdown[2], (int) $dateBreakdown[1]);
                    } elseif (str_starts_with($fullTime, 'Gestern')) {
                        $time->subDay();
                    }
                    if (preg_match('/(\d{2}):(\d{2})/', $fullTime, $timeBreakdown)) {
                        $time->setTime((int) $timeBreakdown[1], (int) $timeBreakdown[2]);
                    }
                    $time = $time->toDateTime();

                    $fullAd = $browser->request('GET', $url);
                    // Ad pages are served in two layouts; the ids below exist in both.
                    $fullAd->filter('#viewad-details li')->each(function (Crawler $detailsNode) use (&$ad) {
                        if (str_starts_with($detailsNode->text(), 'Zustand')) {
                            $ad->condition = $detailsNode->filter('span')->last()->text();
                        }
                    });
                    $title = $node->filter('h3 a')->text();
                    $description = $fullAd->filter('#viewad-description-text');
                    $description = $description->count() === 0 ? '' : $description->text();

                    // First profile link is the avatar with initials, the second one carries the name.
                    $profile = $fullAd->filter('#viewad-contact a[href*="userId"]')->eq(1);

                    $ad->title = $title;
                    $ad->description = $description;
                    $ad->date = $time;
                    // Thousands are written with a dot ("1.200 €").
                    $ad->price = isset($priceBreakdown[1]) ? str_replace('.', '', $priceBreakdown[1]) : null;
                    $ad->full_price = $fullPrice;
                    $fullAddress = $fullAd->filter('#viewad-locality');
                    $ad->full_address = $fullAddress->count() === 0 ? '' : $fullAddress->text();
                    $ad->zipcode = $locationBreakdown[1] ?? null;
                    $ad->city = $locationBreakdown[2] ?? null;
                    $ad->seller = $profile->count() === 0 ? null : $profile->link()->getUri();
                    $ad->seller_name = $profile->count() === 0 ? null : $profile->text();
                    $ad->negotiable = stripos($fullPrice, 'VB') !== false;
                    // Top ads have no marker of their own, only a "TOP" badge svg placed before the article.
                    $ad->top_promotion = $node->previousAll()->filter('svg')->count() > 0;
                    $ad->shipping_possible = in_array('Versand möglich', $node->filter('[data-dhl-promotion]')->each(fn (Crawler $badge) => $badge->text()));
                    $ad->buy_directly = $node->filter('svg[data-title="sendMoneyOutline"]')->count() > 0;
                    $ad->url = $url;

                    foreach (['english', 'englische', "kickstarter", "gamefound"] as $string) {
                        if (stripos($description, $string) !== false || stripos($title, $string) !== false) {
                            $notifications[$ad->url] = [
                                'title' => $ad->title,
                                'url' => $ad->url
                            ];
                            $ad->in_english = true;
                            break;
                        }
                    }

                    foreach ($gameNames as $name) {
//                        if (levenshtein($ad->title, $name, 1, 1, 0) < 5) {
                        // Whole-word match, so that "EGO" does not match "Lego".
                        if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($name, '/') . '(?![\p{L}\p{N}])/iu', $ad->title)) {
                            $notifications[$ad->url] = [
                                'title' => $ad->title,
                                'url' => $ad->url
                            ];
                            $ad->flagged = true;
                            break;
                        }
                    }

                    $ad->save();
                    $newAds++;

                    $microseconds = rand(1000000, 2000000);
                    usleep($microseconds);
                });

                // Ads are listed newest first, so two pages in a row without new ads means we caught up.
                $pagesWithoutNewAds = $newAds === 0 ? $pagesWithoutNewAds + 1 : 0;
                if ($pagesWithoutNewAds === 2) {
                    $this->line("No new ads on the last two pages, stopping at page $i.");
                    break;
                }
            }

            if (count($notifications) > 0) {
                Mail::to('raskolazic@gmail.com')->send(new ClassifiedUpdate($notifications));
            }
            $newCount = Classified::count();
            $msg = "Finished scraping. Old ad count: $currentAdCount, new count: $newCount";
            Log::channel('scrape')->info($msg);
            $this->info($msg);
        } catch (\Throwable $e) {
            $msg = "Scrape failed: {$e->getMessage()}";
            Log::channel('scrape')->error($msg);
            $this->error($msg);
            try {
                Mail::to('raskolazic@gmail.com')->send(new ClassifiedAlert($msg));
            } catch (\Throwable $mailError) {
                Log::channel('scrape')->error("Could not send the alert email: {$mailError->getMessage()}");
            }
            throw $e;
        }
    }
}
