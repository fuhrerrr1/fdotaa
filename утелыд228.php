<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ---------- НАСТРОЙКИ БАЗЫ ДАННЫХ ----------
$host = 'localhost';
$dbname = 'fdota_db';
$dbuser = 'root';
$dbpass = 'root';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $dbuser, $dbpass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");
    installDatabase($pdo);
} catch (PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}

function installDatabase($pdo) {
    $stmt = $pdo->query("SHOW TABLES LIKE 'heroes'");
    if ($stmt->rowCount() > 0) return;

    // Создание таблиц
    $pdo->exec("
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role ENUM('user','admin') DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE news (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            image_url VARCHAR(500),
            source_url VARCHAR(500),
            published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB;

        CREATE TABLE heroes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            localized_name VARCHAR(100),
            primary_attr VARCHAR(10),
            attack_type VARCHAR(10),
            win_rate DECIMAL(5,2),
            popularity DECIMAL(5,2),
            image_url VARCHAR(500),
            patch_version VARCHAR(20) DEFAULT '7.41c'
        ) ENGINE=InnoDB;

        CREATE TABLE counter_picks (
            hero_id INT NOT NULL,
            counter_id INT NOT NULL,
            disadvantage DECIMAL(5,2),
            FOREIGN KEY (hero_id) REFERENCES heroes(id) ON DELETE CASCADE,
            FOREIGN KEY (counter_id) REFERENCES heroes(id) ON DELETE CASCADE,
            PRIMARY KEY (hero_id, counter_id)
        ) ENGINE=InnoDB;

        CREATE TABLE international_teams (
            id INT AUTO_INCREMENT PRIMARY KEY,
            team_name VARCHAR(100) NOT NULL,
            region VARCHAR(50),
            invite_type ENUM('direct','qualifier'),
            logo_url VARCHAR(500)
        ) ENGINE=InnoDB;

        CREATE TABLE leaderboard (
            id INT AUTO_INCREMENT PRIMARY KEY,
            rank_pos INT NOT NULL,
            player_name VARCHAR(100) NOT NULL,
            team VARCHAR(100),
            mmr INT NOT NULL,
            win_rate DECIMAL(5,2),
            region VARCHAR(50)
        ) ENGINE=InnoDB;

        CREATE TABLE comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            news_id INT NOT NULL,
            user_id INT NOT NULL,
            comment TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (news_id) REFERENCES news(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;

        CREATE TABLE favorites (
            user_id INT NOT NULL,
            hero_id INT NOT NULL,
            PRIMARY KEY (user_id, hero_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (hero_id) REFERENCES heroes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;

        CREATE TABLE hero_ratings (
            user_id INT NOT NULL,
            hero_id INT NOT NULL,
            rating TINYINT NOT NULL COMMENT '1=like, -1=dislike',
            PRIMARY KEY (user_id, hero_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (hero_id) REFERENCES heroes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;

        CREATE TABLE matches (
            id INT AUTO_INCREMENT PRIMARY KEY,
            team1 VARCHAR(100) NOT NULL,
            team2 VARCHAR(100) NOT NULL,
            score1 INT NOT NULL,
            score2 INT NOT NULL,
            tournament VARCHAR(200),
            match_date DATE
        ) ENGINE=InnoDB;

        CREATE TABLE tournaments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            start_date DATE,
            end_date DATE,
            prize_pool DECIMAL(10,2) NULL,
            location VARCHAR(200),
            status ENUM('upcoming','ongoing','completed') DEFAULT 'upcoming'
        ) ENGINE=InnoDB;

        CREATE TABLE admin_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            action VARCHAR(255) NOT NULL,
            details TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB;
    ");

    // ---------- ГЕРОИ ----------
    $heroes = [
        ['sniper','Sniper','agi','Ranged',53.50,15.20],
        ['spectre','Spectre','agi','Melee',55.21,12.40],
        ['life_stealer','Lifestealer','str','Melee',51.88,10.80],
        ['elder_titan','Elder Titan','str','Melee',54.81,7.60],
        ['dark_willow','Dark Willow','int','Ranged',51.73,11.10],
        ['batrider','Batrider','int','Ranged',45.00,5.40],
        ['lone_druid','Lone Druid','agi','Ranged',49.40,6.80],
        ['chaos_knight','Chaos Knight','str','Melee',50.85,13.20],
        ['huskar','Huskar','str','Ranged',48.20,9.80],
        ['viper','Viper','agi','Ranged',49.60,7.30],
        ['slark','Slark','agi','Melee',50.10,14.50],
        ['tinker','Tinker','int','Ranged',46.90,8.90],
        ['medusa','Medusa','agi','Ranged',52.40,6.10],
        ['phantom_assassin','Phantom Assassin','agi','Melee',50.30,18.30],
        ['invoker','Invoker','int','Ranged',48.70,16.00],
        ['antimage','Anti-Mage','agi','Melee',50.60,13.80],
        ['axe','Axe','str','Melee',49.80,15.70],
        ['bane','Bane','int','Ranged',47.90,4.20],
        ['bloodseeker','Bloodseeker','agi','Melee',51.20,8.10],
        ['crystal_maiden','Crystal Maiden','int','Ranged',52.10,14.40],
        ['drow_ranger','Drow Ranger','agi','Ranged',51.90,10.20],
        ['earthshaker','Earthshaker','str','Melee',50.40,13.50],
        ['juggernaut','Juggernaut','agi','Melee',49.10,16.80],
        ['mirana','Mirana','agi','Ranged',48.50,9.30],
        ['morphling','Morphling','agi','Ranged',47.80,8.60],
        ['shadow_fiend','Shadow Fiend','agi','Ranged',47.20,13.70],
        ['phantom_lancer','Phantom Lancer','agi','Melee',53.10,11.00],
        ['puck','Puck','int','Ranged',52.70,7.80],
        ['pudge','Pudge','str','Melee',45.60,22.10],
        ['razor','Razor','agi','Ranged',51.40,6.50],
        ['sand_king','Sand King','str','Melee',50.90,9.20],
        ['storm_spirit','Storm Spirit','int','Ranged',49.30,11.70],
        ['sven','Sven','str','Melee',53.80,10.40],
        ['tiny','Tiny','str','Melee',48.90,12.00],
        ['vengeful_spirit','Vengeful Spirit','agi','Ranged',52.30,8.70],
        ['windranger','Windranger','int','Ranged',50.70,11.90],
        ['zeus','Zeus','int','Ranged',53.30,14.90],
        ['lina','Lina','int','Ranged',49.80,13.60],
        ['lich','Lich','int','Ranged',51.50,9.80],
        ['lion','Lion','int','Ranged',50.00,15.20],
        ['shadow_shaman','Shadow Shaman','int','Ranged',48.60,7.40],
        ['slardar','Slardar','str','Melee',52.80,8.10],
        ['tidehunter','Tidehunter','str','Melee',48.40,11.30],
        ['witch_doctor','Witch Doctor','int','Ranged',53.60,13.40],
        ['riki','Riki','agi','Melee',54.20,9.70],
        ['enigma','Enigma','int','Ranged',50.20,6.20],
        ['necrolyte','Necrophos','int','Ranged',52.90,7.10],
        ['warlock','Warlock','int','Ranged',55.00,10.60],
        ['beastmaster','Beastmaster','str','Melee',48.80,5.90],
        ['queenofpain','Queen of Pain','int','Ranged',49.40,10.80],
        ['venomancer','Venomancer','agi','Ranged',50.10,6.40],
        ['faceless_void','Faceless Void','agi','Melee',51.70,15.50],
        ['skeleton_king','Wraith King','str','Melee',53.40,12.20],
        ['death_prophet','Death Prophet','int','Ranged',48.50,7.80],
        ['pugna','Pugna','int','Ranged',47.60,5.30],
        ['templar_assassin','Templar Assassin','agi','Ranged',49.90,9.10],
        ['luna','Luna','agi','Ranged',51.30,11.40],
        ['dragon_knight','Dragon Knight','str','Melee',53.70,14.60],
        ['dazzle','Dazzle','int','Ranged',50.80,6.70],
        ['clockwerk','Clockwerk','str','Melee',49.20,8.50],
        ['leshrac','Leshrac','int','Ranged',52.20,7.00],
        ['natures_prophet','Nature\'s Prophet','int','Ranged',47.90,8.30],
        ['dark_seer','Dark Seer','int','Ranged',48.40,4.90],
        ['clinkz','Clinkz','agi','Ranged',50.50,6.30],
        ['omniknight','Omniknight','str','Melee',51.20,6.10],
        ['enchantress','Enchantress','int','Ranged',53.10,8.00],
        ['broodmother','Broodmother','agi','Melee',45.40,4.20],
        ['weaver','Weaver','agi','Ranged',52.00,10.90],
        ['jakiro','Jakiro','int','Ranged',51.60,9.50],
        ['chen','Chen','int','Ranged',48.90,3.80],
        ['doom','Doom','str','Melee',51.00,9.20],
        ['ancient_apparition','Ancient Apparition','int','Ranged',49.70,7.60],
        ['ursa','Ursa','agi','Melee',53.90,13.30],
        ['spirit_breaker','Spirit Breaker','str','Melee',54.50,14.70],
        ['gyrocopter','Gyrocopter','agi','Ranged',50.60,8.80],
        ['alchemist','Alchemist','str','Melee',46.80,6.00],
        ['silencer','Silencer','int','Ranged',50.90,10.10],
        ['outworld_devourer','Outworld Destroyer','int','Ranged',49.30,7.40],
        ['lycan','Lycan','str','Melee',52.40,5.70],
        ['brewmaster','Brewmaster','str','Melee',50.20,5.10],
        ['shadow_demon','Shadow Demon','int','Ranged',48.10,4.40],
        ['meepo','Meepo','agi','Melee',51.70,5.20],
        ['treant_protector','Treant Protector','str','Melee',53.00,9.40],
        ['ogre_magi','Ogre Magi','int','Ranged',54.10,12.90],
        ['undying','Undying','str','Melee',51.40,8.30],
        ['rubick','Rubick','int','Ranged',47.50,14.20],
        ['disruptor','Disruptor','int','Ranged',52.60,10.00],
        ['nyx_assassin','Nyx Assassin','agi','Melee',50.30,7.80],
        ['naga_siren','Naga Siren','agi','Melee',48.70,5.90],
        ['keeper_of_the_light','Keeper of the Light','int','Ranged',51.80,6.60],
        ['io','Io','str','Ranged',46.50,4.70],
        ['visage','Visage','int','Ranged',52.10,4.30],
        ['troll_warlord','Troll Warlord','agi','Melee',50.80,7.20],
        ['centaur_warrunner','Centaur Warrunner','str','Melee',53.20,11.50],
        ['magnataur','Magnus','str','Melee',48.30,9.80],
        ['shredder','Timbersaw','str','Melee',50.70,8.40],
        ['bristleback','Bristleback','str','Melee',51.90,11.80],
        ['tusk','Tusk','str','Melee',52.50,10.30],
        ['skywrath_mage','Skywrath Mage','int','Ranged',49.60,8.90],
        ['abaddon','Abaddon','str','Melee',54.80,9.10],
        ['legion_commander','Legion Commander','str','Melee',52.70,14.10],
        ['techies','Techies','int','Ranged',44.50,6.20],
        ['ember_spirit','Ember Spirit','agi','Melee',48.60,11.20],
        ['earth_spirit','Earth Spirit','str','Melee',50.40,7.50],
        ['abyssal_underlord','Underlord','str','Melee',51.30,5.80],
        ['terrorblade','Terrorblade','agi','Melee',47.90,7.70],
        ['phoenix','Phoenix','str','Ranged',53.40,8.20],
        ['oracle','Oracle','int','Ranged',49.80,5.60],
        ['winter_wyvern','Winter Wyvern','int','Ranged',48.50,4.50],
        ['arc_warden','Arc Warden','agi','Ranged',47.20,5.30],
        ['monkey_king','Monkey King','agi','Melee',52.90,14.80],
        ['pangolier','Pangolier','agi','Melee',50.20,9.90],
        ['grimstroke','Grimstroke','int','Ranged',49.10,6.80],
        ['mars','Mars','str','Melee',51.60,10.70],
        ['void_spirit','Void Spirit','int','Ranged',48.90,8.60],
        ['snapfire','Snapfire','str','Ranged',52.30,9.40],
        ['hoodwink','Hoodwink','agi','Ranged',53.70,10.10],
        ['dawnbreaker','Dawnbreaker','str','Melee',54.40,11.90],
        ['marci','Marci','str','Melee',55.10,13.20],
        ['primal_beast','Primal Beast','str','Melee',53.80,12.10],
        ['muerta','Muerta','int','Ranged',51.20,9.30]
    ];
    $heroInsert = $pdo->prepare("INSERT INTO heroes (name, localized_name, primary_attr, attack_type, win_rate, popularity, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($heroes as $h) {
        $image_url = "https://cdn.cloudflare.steamstatic.com/apps/dota2/images/dota_react/heroes/{$h[0]}.png";
        $heroInsert->execute([$h[0], $h[1], $h[2], $h[3], $h[4], $h[5], $image_url]);
    }

    // ---------- КОНТРПИКИ ----------
    $counters = [
        ['huskar','slark',2.41], ['huskar','ancient_apparition',3.15],
        ['viper','tinker',4.06], ['viper','broodmother',2.87],
        ['sniper','medusa',3.37], ['sniper','spectre',2.95],
        ['spectre','elder_titan',2.10], ['spectre','slardar',1.88],
        ['dark_willow','life_stealer',1.95], ['dark_willow','phantom_lancer',2.22],
        ['phantom_assassin','axe',3.44], ['phantom_assassin','spectre',2.76],
        ['invoker','nyx_assassin',2.54], ['invoker','spirit_breaker',2.31],
        ['pudge','ursa',3.12], ['pudge','lifestealer',2.89],
        ['drow_ranger','phantom_assassin',3.05], ['drow_ranger','storm_spirit',2.64],
        ['crystal_maiden','slark',1.43], ['crystal_maiden','spirit_breaker',1.87],
        ['axe','monkey_king',2.25], ['axe','weaver',2.01],
        ['juggernaut','shadow_demon',2.78], ['juggernaut','pugna',2.39],
        ['storm_spirit','antimage',2.92], ['storm_spirit','doom',2.55],
        ['lina','pugna',1.97], ['lina','nyx_assassin',1.84],
        ['shadow_shaman','nyx_assassin',1.76], ['shadow_shaman','night_stalker',2.13],
        ['tidehunter','monkey_king',2.46], ['tidehunter','timbersaw',2.18],
        ['witch_doctor','slark',1.55], ['witch_doctor','clockwerk',1.93],
        ['sven','enchantress',2.41], ['sven','brewmaster',2.04],
        ['magnus','rubick',2.88], ['magnus','bane',2.33],
        ['bristleback','silencer',2.67], ['bristleback','ancient_apparition',2.14],
        ['legion_commander','dazzle',2.35], ['legion_commander','oracle',2.02],
        ['techies','zeus',2.21], ['techies','spectre',2.76],
        ['phoenix','silencer',2.11], ['phoenix','nyx_assassin',1.98],
        ['monkey_king','ursa',2.65], ['monkey_king','batrider',2.29],
        ['pangolier','bloodseeker',2.44], ['pangolier','doom',2.15],
        ['mars','necrolyte',2.38], ['mars','timbersaw',2.07],
        ['void_spirit','antimage',2.56], ['void_spirit','dragon_knight',2.31],
        ['snapfire','phantom_assassin',2.19], ['snapfire','sniper',2.58],
        ['hoodwink','spectre',2.83], ['hoodwink','antimage',2.47],
        ['dawnbreaker','weaver',2.74], ['dawnbreaker','ursa',2.33],
        ['marci','bristleback',2.61], ['marci','axe',2.29],
        ['primal_beast','venomancer',2.22], ['primal_beast','viper',2.45],
        ['muerta','slark',2.51], ['muerta','phantom_lancer',2.37],
        ['antimage','medusa',1.98], ['antimage','phantom_lancer',2.12],
        ['axe','dazzle',2.01], ['axe','ancient_apparition',1.85],
        ['bloodseeker','slark',2.33], ['bloodseeker','phantom_assassin',2.04],
        ['chaos_knight','elder_titan',1.93], ['chaos_knight','spectre',2.21],
        ['ember_spirit','nyx_assassin',2.47], ['ember_spirit','doom',2.17],
        ['lycan','tinker',2.55], ['lycan','batrider',2.30],
        ['meepo','earthshaker',3.21], ['meepo','wyvern',2.78],
        ['rubick','nyx_assassin',1.89], ['rubick','bane',2.14],
        ['slardar','undying',1.99], ['slardar','weaver',2.13],
        ['terrorblade','phantom_lancer',2.41], ['terrorblade','slark',2.19],
        ['troll_warlord','phantom_assassin',2.82], ['troll_warlord','axe',2.66],
        ['tusk','phoenix',2.08], ['tusk','silencer',1.92],
        ['zeus','spectre',3.11], ['zeus','nyx_assassin',2.76]
    ];
    $counterInsert = $pdo->prepare("INSERT INTO counter_picks (hero_id, counter_id, disadvantage) SELECT h1.id, h2.id, ? FROM heroes h1, heroes h2 WHERE h1.name = ? AND h2.name = ?");
    foreach ($counters as $c) {
        $counterInsert->execute([$c[2], $c[0], $c[1]]);
    }

    // ---------- НОВОСТИ ----------
    $pdo->exec("INSERT INTO news (title, content, image_url, source_url) VALUES
        ('Патч 7.41c: изменения героев', 'Valve выпустила обновление, затронувшее Sniper, Lifestealer, Batrider и других. Полный список — по ссылке.', 'https://i.imgur.com/9GgMq0o.jpg', 'https://www.dota2.com/patches/7.41c'),
        ('The International 2026 пройдёт в Шанхае', 'Главный турнир года состоится 13–23 августа. Призовой фонд: $1,600,000. Прямые инвайты получили 7 команд.', 'https://i.imgur.com/R5QzC1O.jpg', 'https://www.dota2.com/international2026'),
        ('Новый герой: Ringmaster анонсирован', 'Valve представила нового героя — Ringmaster, который появится в следующем крупном обновлении. Подробности на официальном сайте.', 'https://i.imgur.com/ringmaster.jpg', 'https://www.dota2.com/news/ringmaster'),
        ('Рейтинговая система: изменения MMR', 'В патче 7.41c внесены правки в систему подбора игроков, а также изменён расчёт MMR для высоких рангов.', 'https://i.imgur.com/mmr_update.jpg', 'https://blog.dota2.com/2026/05/mmr-changes'),
        ('DreamLeague Season 25: результаты', 'Team Liquid одержала победу в DreamLeague Season 25, обыграв Team Falcons со счётом 3:1. Призовой фонд — $1,000,000.', 'https://i.imgur.com/dreamleague.jpg', 'https://www.dota2.com/esports/dreamleague25')
    ");

    // ---------- КОМАНДЫ THE INTERNATIONAL 2026 ----------
    $pdo->exec("INSERT INTO international_teams (team_name, region, invite_type, logo_url) VALUES
        ('Team Liquid','Europe','direct','https://i.imgur.com/teamliquid.png'),
        ('Team Falcons','MENA','direct','https://i.imgur.com/falcons.png'),
        ('Aurora Gaming','SEA','direct','https://i.imgur.com/aurora.png'),
        ('Tundra Esports','Europe','direct','https://i.imgur.com/tundra.png'),
        ('Xtreme Gaming','China','direct','https://i.imgur.com/xtreme.png'),
        ('Team Yandex','CIS','direct','https://i.imgur.com/yandex.png'),
        ('BetBoom Team','SA','direct','https://i.imgur.com/betboom.png'),
        ('Gaimin Gladiators','Europe','qualifier','https://i.imgur.com/gaimin.png'),
        ('Beastcoast','SA','qualifier','https://i.imgur.com/beastcoast.png'),
        ('Talon Esports','SEA','qualifier','https://i.imgur.com/talon.png'),
        ('Evil Geniuses','NA','qualifier','https://i.imgur.com/eg.png'),
        ('PSG.LGD','China','qualifier','https://i.imgur.com/lgd.png')
    ");

    // ---------- ЛИДЕРЫ ----------
    $pdo->exec("INSERT INTO leaderboard (rank_pos, player_name, team, mmr, win_rate, region) VALUES
        (1, 'NAVI.Niku', 'NAVI', 17250, 58.4, 'Europe'),
        (2, 'PV.Satanic', 'PV', 17180, 57.9, 'Europe'),
        (3, 'TY.医者watson', 'Team Yandex', 17120, 56.8, 'CIS'),
        (4, 'Tundra.Ari', 'Tundra Esports', 17090, 57.2, 'Europe'),
        (5, 'Tundra.Pure', 'Tundra Esports', 17040, 56.5, 'Europe'),
        (6, 'XG.NothingToSay', 'Xtreme Gaming', 16980, 55.8, 'China'),
        (7, 'TSpirit.Yatoro', 'TSpirit', 16940, 55.1, 'SA'),
        (8, 'LGD.Wisper', 'LGD', 16870, 54.9, 'Europe'),
        (9, 'Yatoro', 'Team Yandex', 16830, 54.6, 'CIS'),
        (10, 'FLCN.AMMAR_THE_F', 'FLCN', 12790, 53.8, 'SEA')
    ");

    // ---------- МАТЧИ ----------
    $pdo->exec("INSERT INTO matches (team1, team2, score1, score2, tournament, match_date) VALUES
        ('Team Liquid', 'Team Falcons', 3, 1, 'DreamLeague S25', '2026-05-15'),
        ('Tundra Esports', 'Xtreme Gaming', 2, 0, 'ESL One Birmingham', '2026-05-12'),
        ('Team Yandex', 'Gaimin Gladiators', 2, 1, 'BetBoom Dacha', '2026-05-10'),
        ('PSG.LGD', 'Beastcoast', 2, 0, 'The International 2026 Qualifiers', '2026-07-01'),
        ('Evil Geniuses', 'Talon Esports', 1, 2, 'The International 2026 Qualifiers', '2026-07-02')
    ");

    // ---------- ТУРНИРЫ (все The International 2011–2026) ----------
    $pdo->exec("INSERT INTO tournaments (name, start_date, end_date, prize_pool, location, status) VALUES
        ('The International 2011', '2011-08-17', '2011-08-21', 1600000, 'Кёльн, Германия', 'completed'),
        ('The International 2012', '2012-08-27', '2012-08-31', 1600000, 'Сиэтл, США', 'completed'),
        ('The International 2013', '2013-08-07', '2013-08-11', 2800000, 'Сиэтл, США', 'completed'),
        ('The International 2014', '2014-07-18', '2014-07-21', 10900000, 'Сиэтл, США', 'completed'),
        ('The International 2015', '2015-08-03', '2015-08-08', 18400000, 'Сиэтл, США', 'completed'),
        ('The International 2016', '2016-08-08', '2016-08-13', 20700000, 'Сиэтл, США', 'completed'),
        ('The International 2017', '2017-08-07', '2017-08-12', 24700000, 'Сиэтл, США', 'completed'),
        ('The International 2018', '2018-08-20', '2018-08-25', 25500000, 'Ванкувер, Канада', 'completed'),
        ('The International 2019', '2019-08-20', '2019-08-25', 34300000, 'Шанхай, Китай', 'completed'),
        ('The International 2021', '2021-10-07', '2021-10-17', 40000000, 'Бухарест, Румыния', 'completed'),
        ('The International 2022', '2022-10-20', '2022-10-30', 18900000, 'Сингапур', 'completed'),
        ('The International 2023', '2023-10-12', '2023-10-29', 3000000, 'Сиэтл, США', 'completed'),
        ('The International 2024', '2024-09-15', '2024-09-22', 2600000, 'Копенгаген, Дания', 'completed'),
        ('The International 2025', '2025-09-10', '2025-09-20', NULL, 'Место неизвестно', 'upcoming'),
        ('The International 2026', '2026-08-13', '2026-08-23', 1600000, 'Шанхай, Китай', 'upcoming'),
        ('DreamLeague Season 25', '2026-05-01', '2026-05-15', 1000000, 'Online', 'completed'),
        ('ESL One Birmingham 2026', '2026-04-20', '2026-04-28', 500000, 'Бирмингем, Англия', 'completed'),
        ('BetBoom Dacha 2026', '2026-05-05', '2026-05-12', 250000, 'Online', 'completed')
    ");

    // Администратор
    $adminPass = password_hash('admin123', PASSWORD_BCRYPT);
    $pdo->exec("INSERT INTO users (username, email, password, role) VALUES ('admin', 'admin@fdota.ru', '$adminPass', 'admin')");
}

// ---------- МАРШРУТИЗАЦИЯ ----------
$page = $_GET['page'] ?? 'home';

// AJAX-поиск героев
if ($page === 'ajax_search_heroes') {
    header('Content-Type: application/json');
    $term = $_GET['term'] ?? '';
    $stmt = $pdo->prepare("SELECT id, localized_name FROM heroes WHERE localized_name LIKE ? LIMIT 10");
    $stmt->execute(["%$term%"]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// Выход
if ($page === 'logout') {
    session_destroy();
    header('Location: ?page=home');
    exit;
}

// Регистрация
if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $errors = [];
    if (strlen($username) < 3) $errors[] = "Логин должен быть не менее 3 символов.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Некорректный email.";
    if (strlen($password) < 6) $errors[] = "Пароль должен быть не менее 6 символов.";
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    if ($stmt->fetch()) $errors[] = "Пользователь с таким логином или email уже существует.";
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hash]);
        $_SESSION['user_id'] = $pdo->lastInsertId();
        $_SESSION['username'] = $username;
        $_SESSION['role'] = 'user';
        header('Location: ?page=home');
        exit;
    }
}

// Вход
if ($page === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        header('Location: ?page=home');
        exit;
    } else {
        $loginError = "Неверный логин или пароль.";
    }
}

// Избранное / Рейтинг / Комментарии
if (isset($_SESSION['user_id'])) {
    if ($page === 'add_favorite' && isset($_GET['hero_id'])) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO favorites (user_id, hero_id) VALUES (?, ?)");
        $stmt->execute([$_SESSION['user_id'], (int)$_GET['hero_id']]);
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '?page=heroes'));
        exit;
    }
    if ($page === 'remove_favorite' && isset($_GET['hero_id'])) {
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND hero_id = ?");
        $stmt->execute([$_SESSION['user_id'], (int)$_GET['hero_id']]);
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '?page=heroes'));
        exit;
    }
    if ($page === 'rate_hero' && isset($_GET['hero_id'], $_GET['rating'])) {
        $rating = (int)$_GET['rating'] > 0 ? 1 : -1;
        $stmt = $pdo->prepare("REPLACE INTO hero_ratings (user_id, hero_id, rating) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], (int)$_GET['hero_id'], $rating]);
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? '?page=heroes'));
        exit;
    }
}

if ($page === 'add_comment' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id'])) {
    $news_id = (int)$_POST['news_id'];
    $comment = trim($_POST['comment']);
    if ($comment) {
        $stmt = $pdo->prepare("INSERT INTO comments (news_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$news_id, $_SESSION['user_id'], $comment]);
    }
    header("Location: ?page=news&p=" . ($_POST['p'] ?? 1) . "#comments-$news_id");
    exit;
}

// Админ-панель
$adminMsg = '';
$editNews = null;
$editTeam = null;
$editLeader = null;
$editMatch = null;
$editTournament = null;

if ($page === 'admin' && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    // --- НОВОСТИ ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_news'])) {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $image_url = trim($_POST['image_url']);
        $source_url = trim($_POST['source_url']);
        if ($_POST['news_id'] ?? '') {
            $stmt = $pdo->prepare("UPDATE news SET title=?, content=?, image_url=?, source_url=? WHERE id=?");
            $stmt->execute([$title, $content, $image_url, $source_url, (int)$_POST['news_id']]);
            $adminMsg = "Новость обновлена.";
            $pdo->prepare("INSERT INTO admin_logs (user_id, action, details) VALUES (?, 'update_news', ?)")->execute([$_SESSION['user_id'], "ID " . (int)$_POST['news_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO news (title, content, image_url, source_url) VALUES (?, ?, ?, ?)");
            $stmt->execute([$title, $content, $image_url, $source_url]);
            $adminMsg = "Новость добавлена.";
            $pdo->prepare("INSERT INTO admin_logs (user_id, action, details) VALUES (?, 'add_news', ?)")->execute([$_SESSION['user_id'], "Заголовок: $title"]);
        }
    }
    if (isset($_GET['delete_news'])) {
        $pdo->prepare("DELETE FROM news WHERE id = ?")->execute([(int)$_GET['delete_news']]);
        $adminMsg = "Новость удалена.";
        $pdo->prepare("INSERT INTO admin_logs (user_id, action, details) VALUES (?, 'delete_news', ?)")->execute([$_SESSION['user_id'], "ID " . (int)$_GET['delete_news']]);
    }
    if (isset($_GET['edit_news'])) {
        $stmt = $pdo->prepare("SELECT * FROM news WHERE id = ?");
        $stmt->execute([(int)$_GET['edit_news']]);
        $editNews = $stmt->fetch();
    }

    // --- ГЕРОИ ---
    if (isset($_POST['update_hero'])) {
        $stmt = $pdo->prepare("UPDATE heroes SET win_rate = ?, popularity = ? WHERE id = ?");
        $stmt->execute([$_POST['win_rate'], $_POST['popularity'], (int)$_POST['hero_id']]);
        $adminMsg = "Герой обновлён.";
        $pdo->prepare("INSERT INTO admin_logs (user_id, action, details) VALUES (?, 'update_hero', ?)")->execute([$_SESSION['user_id'], "ID " . (int)$_POST['hero_id']]);
    }

    // --- КОНТРПИКИ ---
    if (isset($_POST['add_counter'])) {
        $stmt = $pdo->prepare("INSERT IGNORE INTO counter_picks (hero_id, counter_id, disadvantage) VALUES (?, ?, ?)");
        $stmt->execute([(int)$_POST['hero_id'], (int)$_POST['counter_id'], (float)$_POST['disadvantage']]);
        $adminMsg = "Контрпик добавлен.";
    }
    if (isset($_GET['delete_counter'])) {
        $pdo->prepare("DELETE FROM counter_picks WHERE hero_id = ? AND counter_id = ?")->execute([(int)$_GET['hero_id'], (int)$_GET['counter_id']]);
        $adminMsg = "Контрпик удалён.";
    }

    // --- КОМАНДЫ TI ---
    if (isset($_POST['save_team'])) {
        $team_name = trim($_POST['team_name']);
        $region = trim($_POST['region']);
        $invite_type = $_POST['invite_type'];
        $logo_url = trim($_POST['logo_url']);
        if ($_POST['team_id'] ?? '') {
            $stmt = $pdo->prepare("UPDATE international_teams SET team_name=?, region=?, invite_type=?, logo_url=? WHERE id=?");
            $stmt->execute([$team_name, $region, $invite_type, $logo_url, (int)$_POST['team_id']]);
            $adminMsg = "Команда обновлена.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO international_teams (team_name, region, invite_type, logo_url) VALUES (?, ?, ?, ?)");
            $stmt->execute([$team_name, $region, $invite_type, $logo_url]);
            $adminMsg = "Команда добавлена.";
        }
    }
    if (isset($_GET['delete_team'])) {
        $pdo->prepare("DELETE FROM international_teams WHERE id = ?")->execute([(int)$_GET['delete_team']]);
        $adminMsg = "Команда удалена.";
    }
    if (isset($_GET['edit_team'])) {
        $stmt = $pdo->prepare("SELECT * FROM international_teams WHERE id = ?");
        $stmt->execute([(int)$_GET['edit_team']]);
        $editTeam = $stmt->fetch();
    }

    // --- ЛИДЕРЫ ---
    if (isset($_POST['save_leader'])) {
        $player_name = trim($_POST['player_name']);
        $team = trim($_POST['team']);
        $mmr = (int)$_POST['mmr'];
        $win_rate = (float)$_POST['win_rate'];
        $region = trim($_POST['region']);
        $rank_pos = (int)$_POST['rank_pos'];
        if ($_POST['leader_id'] ?? '') {
            $stmt = $pdo->prepare("UPDATE leaderboard SET player_name=?, team=?, mmr=?, win_rate=?, region=?, rank_pos=? WHERE id=?");
            $stmt->execute([$player_name, $team, $mmr, $win_rate, $region, $rank_pos, (int)$_POST['leader_id']]);
            $adminMsg = "Лидер обновлён.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO leaderboard (rank_pos, player_name, team, mmr, win_rate, region) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$rank_pos, $player_name, $team, $mmr, $win_rate, $region]);
            $adminMsg = "Лидер добавлен.";
        }
    }
    if (isset($_GET['delete_leader'])) {
        $pdo->prepare("DELETE FROM leaderboard WHERE id = ?")->execute([(int)$_GET['delete_leader']]);
        $adminMsg = "Лидер удалён.";
    }
    if (isset($_GET['edit_leader'])) {
        $stmt = $pdo->prepare("SELECT * FROM leaderboard WHERE id = ?");
        $stmt->execute([(int)$_GET['edit_leader']]);
        $editLeader = $stmt->fetch();
    }

    // --- МАТЧИ ---
    if (isset($_POST['save_match'])) {
        $team1 = trim($_POST['team1']);
        $team2 = trim($_POST['team2']);
        $score1 = (int)$_POST['score1'];
        $score2 = (int)$_POST['score2'];
        $tournament = trim($_POST['tournament']);
        $match_date = $_POST['match_date'];
        if ($_POST['match_id'] ?? '') {
            $stmt = $pdo->prepare("UPDATE matches SET team1=?, team2=?, score1=?, score2=?, tournament=?, match_date=? WHERE id=?");
            $stmt->execute([$team1, $team2, $score1, $score2, $tournament, $match_date, (int)$_POST['match_id']]);
            $adminMsg = "Матч обновлён.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO matches (team1, team2, score1, score2, tournament, match_date) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$team1, $team2, $score1, $score2, $tournament, $match_date]);
            $adminMsg = "Матч добавлен.";
        }
    }
    if (isset($_GET['delete_match'])) {
        $pdo->prepare("DELETE FROM matches WHERE id = ?")->execute([(int)$_GET['delete_match']]);
        $adminMsg = "Матч удалён.";
    }
    if (isset($_GET['edit_match'])) {
        $stmt = $pdo->prepare("SELECT * FROM matches WHERE id = ?");
        $stmt->execute([(int)$_GET['edit_match']]);
        $editMatch = $stmt->fetch();
    }

    // --- ТУРНИРЫ ---
    if (isset($_POST['save_tournament'])) {
        $name = trim($_POST['name']);
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $prize_pool = $_POST['prize_pool'] === '' ? NULL : (float)$_POST['prize_pool'];
        $location = trim($_POST['location']);
        $status = $_POST['status'];
        if ($_POST['tournament_id'] ?? '') {
            $stmt = $pdo->prepare("UPDATE tournaments SET name=?, start_date=?, end_date=?, prize_pool=?, location=?, status=? WHERE id=?");
            $stmt->execute([$name, $start_date, $end_date, $prize_pool, $location, $status, (int)$_POST['tournament_id']]);
            $adminMsg = "Турнир обновлён.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO tournaments (name, start_date, end_date, prize_pool, location, status) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$name, $start_date, $end_date, $prize_pool, $location, $status]);
            $adminMsg = "Турнир добавлен.";
        }
    }
    if (isset($_GET['delete_tournament'])) {
        $pdo->prepare("DELETE FROM tournaments WHERE id = ?")->execute([(int)$_GET['delete_tournament']]);
        $adminMsg = "Турнир удалён.";
    }
    if (isset($_GET['edit_tournament'])) {
        $stmt = $pdo->prepare("SELECT * FROM tournaments WHERE id = ?");
        $stmt->execute([(int)$_GET['edit_tournament']]);
        $editTournament = $stmt->fetch();
    }
}

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FDOTA — статистика Dota 2</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:#1a1a1a;color:#e0e0e0;display:flex;flex-direction:column;min-height:100vh}
        .container{width:90%;max-width:1200px;margin:0 auto;padding:20px;flex:1}
        a{color:#ff4b2b;text-decoration:none}
        a:hover{text-decoration:underline}
        .btn{display:inline-block;background:#ff4b2b;color:#fff;padding:8px 16px;border-radius:4px;text-decoration:none;margin-top:10px;border:none;cursor:pointer;font-size:14px}
        .btn:hover{background:#ff3a1a;text-decoration:none}
        header{background:#111;padding:15px 0;box-shadow:0 2px 5px rgba(0,0,0,0.5)}
        header .container{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap}
        .logo{display:flex;align-items:center;text-decoration:none}
        .logo-text{font-size:28px;font-weight:bold;background:linear-gradient(45deg,#ff4b2b,#ff416c);-webkit-background-clip:text;-webkit-text-fill-color:transparent;margin-right:10px}
        .logo-sub{font-size:12px;color:#aaa}
        nav ul{list-style:none;display:flex;gap:25px;flex-wrap:wrap}
        nav ul li a{color:#ccc;font-weight:500;transition:color .3s}
        nav ul li a:hover{color:#ff4b2b}
        footer{background:#111;color:#888;text-align:center;padding:20px 0;margin-top:40px}
        .hero-section{text-align:center;padding:40px 0}
        .home-columns{display:flex;gap:30px;flex-wrap:wrap}
        .latest-news,.popular-heroes{flex:1;min-width:300px;background:#222;padding:20px;border-radius:8px}
        .news-preview{margin-bottom:15px;border-bottom:1px solid #333;padding-bottom:10px}
        .hero-mini{display:flex;align-items:center;gap:10px;margin-bottom:10px}
        .winrate{color:#4caf50;font-weight:bold}
        .filters{display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap}
        .filters input,.filters select{padding:8px;background:#333;border:1px solid #555;color:#eee;border-radius:4px}
        .heroes-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:20px}
        .hero-card{background:#222;border-radius:8px;padding:15px;text-align:center;transition:transform .2s}
        .hero-card:hover{transform:translateY(-5px)}
        .hero-card img{width:80px;height:auto}
        .hero-detail{display:flex;gap:40px;flex-wrap:wrap}
        .hero-avatar{width:200px}
        .counter-list{list-style:none;padding:0}
        .counter-list li{background:#2a2a2a;margin-bottom:10px;padding:10px;border-radius:4px;display:flex;justify-content:space-between;flex-wrap:wrap}
        .disadvantage{color:#ff4b2b}
        .full-news{background:#222;padding:20px;margin-bottom:20px;border-radius:8px}
        .pagination a{background:#333;padding:5px 10px;margin-right:5px;border-radius:4px;color:#ccc}
        .pagination a.active{background:#ff4b2b;color:#fff}
        .auth-form,.admin-form{background:#222;padding:20px;border-radius:8px;max-width:400px;margin:20px auto}
        .auth-form input,.admin-form input,.admin-form textarea,.admin-form select{width:100%;padding:10px;margin:10px 0;background:#333;border:1px solid #555;color:#eee;border-radius:4px}
        .error-box{background:#5c1a1a;border:1px solid #ff4b2b;padding:10px;border-radius:4px;margin-bottom:15px}
        .success-box{background:#1a5c1a;border:1px solid #4caf50;padding:10px;border-radius:4px;margin-bottom:15px}
        .admin-table{width:100%;border-collapse:collapse;background:#222;margin:20px 0}
        .admin-table th,.admin-table td{padding:10px;border:1px solid #444;text-align:left}
        .admin-table th{background:#333}
        .int-info{background:#222;padding:20px;border-radius:8px;margin-bottom:20px}
        .teams-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:20px}
        .team-card{background:#222;padding:15px;text-align:center;border-radius:8px}
        .leaderboard-table,.prize-table{width:100%;border-collapse:collapse;background:#222;margin-top:10px}
        .leaderboard-table th,.prize-table th{background:#333;padding:10px}
        .leaderboard-table td,.prize-table td{padding:10px;border-bottom:1px solid #444}
        .comment-box{background:#2a2a2a;padding:10px;margin:10px 0;border-radius:4px}
        .rating-buttons a{margin:0 5px}
        .favorite-star{color:gold}
        .admin-section{background:#1e1e1e;padding:15px;margin-bottom:20px;border-radius:8px}
    </style>
</head>
<body>
<header>
    <div class="container">
        <a href="?page=home" class="logo">
            <span class="logo-text">FDOTA</span>
            <span class="logo-sub">Статистика Dota 2</span>
        </a>
        <nav>
            <ul>
                <li><a href="?page=heroes">Герои</a></li>
                <li><a href="?page=news">Новости</a></li>
                <li><a href="?page=international">The International</a></li>
                <li><a href="?page=leaderboard">Лидеры</a></li>
                <li><a href="?page=matches">Матчи</a></li>
                <li><a href="?page=tournaments">Турниры</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if($_SESSION['role'] === 'admin'): ?>
                        <li><a href="?page=admin">Админка</a></li>
                    <?php endif; ?>
                    <li><a href="?page=logout">Выход (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="?page=login">Вход</a></li>
                    <li><a href="?page=register">Регистрация</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </div>
</header>
<main class="container">
<?php
switch ($page) {
    case 'home':
        $heroOfDay = $pdo->query("SELECT id, localized_name, image_url FROM heroes ORDER BY RAND() LIMIT 1")->fetch();
        ?>
        <div class="hero-section">
            <h1>Добро пожаловать на FDOTA</h1>
            <p>Актуальная статистика героев патча 7.41c, новости киберспорта и данные The International 2026.</p>
            <?php if ($heroOfDay): ?>
                <div style="background:#222;padding:15px;border-radius:8px;display:inline-block;margin-top:15px;">
                    <p>🎲 Случайный герой дня:</p>
                    <img src="<?php echo $heroOfDay['image_url']; ?>" alt="" width="60"><br>
                    <strong><a href="?page=hero&id=<?php echo $heroOfDay['id']; ?>"><?php echo $heroOfDay['localized_name']; ?></a></strong>
                </div>
            <?php endif; ?>
        </div>
        <div class="home-columns">
            <div class="latest-news">
                <h2>Последние новости</h2>
                <?php
                $news = $pdo->query("SELECT id, title, content, published_at FROM news ORDER BY published_at DESC LIMIT 3")->fetchAll();
                foreach ($news as $n): ?>
                    <article class="news-preview">
                        <h3><a href="?page=news#news-<?php echo $n['id']; ?>"><?php echo htmlspecialchars($n['title']); ?></a></h3>
                        <p><?php echo mb_substr(strip_tags($n['content']), 0, 120) . '...'; ?></p>
                        <span class="date"><?php echo date('d.m.Y', strtotime($n['published_at'])); ?></span>
                    </article>
                <?php endforeach; ?>
                <a href="?page=news" class="btn">Все новости</a>
            </div>
            <div class="popular-heroes">
                <h2>Топ героев по винрейту</h2>
                <?php
                $top = $pdo->query("SELECT id, localized_name, win_rate, image_url FROM heroes ORDER BY win_rate DESC LIMIT 5")->fetchAll();
                foreach ($top as $h): ?>
                    <div class="hero-mini">
                        <img src="<?php echo $h['image_url']; ?>" alt="" width="40">
                        <a href="?page=hero&id=<?php echo $h['id']; ?>"><?php echo $h['localized_name']; ?></a>
                        <span class="winrate"><?php echo $h['win_rate']; ?>%</span>
                    </div>
                <?php endforeach; ?>
                <a href="?page=heroes" class="btn">Все герои</a>
            </div>
        </div>
        <?php break;

    case 'heroes':
        $attr = $_GET['attr'] ?? '';
        $search = $_GET['search'] ?? '';
        $where = [];
        $params = [];
        if ($attr) { $where[] = "primary_attr = ?"; $params[] = $attr; }
        if ($search) { $where[] = "localized_name LIKE ?"; $params[] = "%$search%"; }
        $sql = "SELECT * FROM heroes";
        if ($where) $sql .= " WHERE " . implode(' AND ', $where);
        $sql .= " ORDER BY name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $heroes = $stmt->fetchAll();
        ?>
        <h1>Герои Dota 2 — патч 7.41c</h1>
        <div class="filters">
            <input type="text" id="heroSearch" placeholder="Поиск по имени..." value="<?php echo htmlspecialchars($search); ?>">
            <select id="attrFilter" onchange="filterHeroes()">
                <option value="">Все атрибуты</option>
                <option value="str" <?php if($attr==='str') echo 'selected'; ?>>Сила</option>
                <option value="agi" <?php if($attr==='agi') echo 'selected'; ?>>Ловкость</option>
                <option value="int" <?php if($attr==='int') echo 'selected'; ?>>Интеллект</option>
            </select>
        </div>
        <div class="heroes-grid" id="heroesContainer">
            <?php foreach ($heroes as $hero): ?>
                <div class="hero-card" data-name="<?php echo strtolower($hero['localized_name']); ?>" data-attr="<?php echo $hero['primary_attr']; ?>">
                    <img src="<?php echo $hero['image_url']; ?>" alt="">
                    <h3><?php echo $hero['localized_name']; ?></h3>
                    <p>Винрейт: <span class="winrate"><?php echo $hero['win_rate']; ?>%</span></p>
                    <p>Популярность: <?php echo $hero['popularity']; ?>%</p>
                    <a href="?page=hero&id=<?php echo $hero['id']; ?>" class="btn">Подробнее</a>
                    <?php if(isset($_SESSION['user_id'])): ?>
                        <?php
                        $favStmt = $pdo->prepare("SELECT 1 FROM favorites WHERE user_id = ? AND hero_id = ?");
                        $favStmt->execute([$_SESSION['user_id'], $hero['id']]);
                        $isFav = $favStmt->fetch();
                        ?>
                        <a href="?page=<?php echo $isFav ? 'remove_favorite' : 'add_favorite'; ?>&hero_id=<?php echo $hero['id']; ?>" class="favorite-star" style="font-size:24px;"><?php echo $isFav ? '★' : '☆'; ?></a>
                    <?php endif; ?>
                    <div class="rating-buttons">
                        <a href="?page=rate_hero&hero_id=<?php echo $hero['id']; ?>&rating=1">👍</a>
                        <a href="?page=rate_hero&hero_id=<?php echo $hero['id']; ?>&rating=-1">👎</a>
                        <?php
                        $rateStmt = $pdo->prepare("SELECT SUM(rating) AS total FROM hero_ratings WHERE hero_id = ?");
                        $rateStmt->execute([$hero['id']]);
                        $rate = $rateStmt->fetch();
                        echo $rate['total'] ?? 0;
                        ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <script>
            function filterHeroes() {
                const search = document.getElementById('heroSearch').value.toLowerCase();
                const attr = document.getElementById('attrFilter').value;
                document.querySelectorAll('.hero-card').forEach(card => {
                    const name = card.dataset.name;
                    const heroAttr = card.dataset.attr;
                    card.style.display = (name.includes(search) && (!attr || heroAttr === attr)) ? '' : 'none';
                });
            }
            document.getElementById('heroSearch').addEventListener('input', filterHeroes);
        </script>
        <?php break;

    case 'hero':
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT * FROM heroes WHERE id = ?");
        $stmt->execute([$id]);
        $hero = $stmt->fetch();
        if (!$hero) { echo "<p>Герой не найден.</p>"; break; }
        $counters = $pdo->prepare("SELECT h.name, h.localized_name, h.win_rate, cp.disadvantage FROM counter_picks cp JOIN heroes h ON cp.counter_id = h.id WHERE cp.hero_id = ? ORDER BY cp.disadvantage DESC");
        $counters->execute([$id]);
        $counterList = $counters->fetchAll();
        ?>
        <div class="hero-detail">
            <div>
                <img src="<?php echo $hero['image_url']; ?>" class="hero-avatar">
                <h1><?php echo $hero['localized_name']; ?></h1>
                <p><strong>Винрейт:</strong> <span class="winrate"><?php echo $hero['win_rate']; ?>%</span></p>
                <p><strong>Популярность:</strong> <?php echo $hero['popularity']; ?>%</p>
                <p><strong>Атрибут:</strong> <?php echo $hero['primary_attr']; ?></p>
                <p><strong>Тип атаки:</strong> <?php echo $hero['attack_type']; ?></p>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="?page=add_favorite&hero_id=<?php echo $hero['id']; ?>">⭐ В избранное</a>
                <?php endif; ?>
            </div>
            <div>
                <h2>Контрпики</h2>
                <ul class="counter-list">
                    <?php foreach ($counterList as $c): ?>
                        <li>
                            <span><?php echo $c['localized_name']; ?></span>
                            <span class="disadvantage">-<?php echo $c['disadvantage']; ?>%</span>
                            <span>Винрейт: <?php echo $c['win_rate']; ?>%</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
        <a href="?page=heroes" class="btn">← Назад</a>
        <?php break;

    case 'news':
        $perPage = 5;
        $pageNum = (int)($_GET['p'] ?? 1);
        $offset = ($pageNum - 1) * $perPage;
        $total = $pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
        $pages = ceil($total / $perPage);
        $news = $pdo->prepare("SELECT * FROM news ORDER BY published_at DESC LIMIT ? OFFSET ?");
        $news->execute([$perPage, $offset]);
        ?>
        <h1>Новости</h1>
        <?php foreach ($news as $item): ?>
            <article class="full-news" id="news-<?php echo $item['id']; ?>">
                <h2><?php echo htmlspecialchars($item['title']); ?></h2>
                <?php if ($item['image_url']): ?>
                    <img src="<?php echo $item['image_url']; ?>" style="max-width:100%; margin:10px 0">
                <?php endif; ?>
                <p><?php echo nl2br(htmlspecialchars($item['content'])); ?></p>
                <small>Опубликовано: <?php echo date('d.m.Y', strtotime($item['published_at'])); ?></small>

                <div id="comments-<?php echo $item['id']; ?>">
                    <h4>Комментарии</h4>
                    <?php
                    $comments = $pdo->prepare("SELECT c.comment, u.username, c.created_at FROM comments c JOIN users u ON c.user_id = u.id WHERE c.news_id = ? ORDER BY c.created_at DESC");
                    $comments->execute([$item['id']]);
                    while ($com = $comments->fetch()): ?>
                        <div class="comment-box">
                            <strong><?php echo htmlspecialchars($com['username']); ?></strong>
                            <small><?php echo $com['created_at']; ?></small>
                            <p><?php echo htmlspecialchars($com['comment']); ?></p>
                        </div>
                    <?php endwhile; ?>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <form method="post" action="?page=add_comment">
                            <input type="hidden" name="news_id" value="<?php echo $item['id']; ?>">
                            <input type="hidden" name="p" value="<?php echo $pageNum; ?>">
                            <textarea name="comment" placeholder="Ваш комментарий..." required style="width:100%; background:#333; color:#eee; border:1px solid #555; padding:5px;"></textarea>
                            <button type="submit" class="btn">Отправить</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
        <div class="pagination">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a href="?page=news&p=<?php echo $i; ?>" class="<?php echo $i === $pageNum ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        <?php break;

    case 'international':
        $teams = $pdo->query("SELECT * FROM international_teams ORDER BY invite_type, team_name")->fetchAll();
        ?>
        <h1>The International 2026</h1>
        <div class="int-info">
            <p><strong>Место:</strong> Шанхай, Китай</p>
            <p><strong>Даты:</strong> 13–23 августа 2026</p>
            <p><strong>Призовой фонд:</strong> $1,600,000</p>
        </div>
        <h2>Распределение призовых</h2>
        <table class="prize-table">
            <tr><th>Место</th><th>Приз</th></tr>
            <tr><td>1</td><td>$600,000</td></tr>
            <tr><td>2</td><td>$350,000</td></tr>
            <tr><td>3</td><td>$200,000</td></tr>
            <tr><td>4</td><td>$150,000</td></tr>
            <tr><td>5-6</td><td>$100,000</td></tr>
            <tr><td>7-8</td><td>$50,000</td></tr>
        </table>
        <h2>Команды</h2>
        <div class="teams-grid">
            <?php foreach ($teams as $team): ?>
                <div class="team-card">
                    <img src="<?php echo $team['logo_url']; ?>" width="80"><br>
                    <strong><?php echo htmlspecialchars($team['team_name']); ?></strong><br>
                    <?php echo $team['invite_type'] === 'direct' ? 'Прямой инвайт' : 'Квалификация'; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php break;

    case 'leaderboard':
        $leaders = $pdo->query("SELECT * FROM leaderboard ORDER BY rank_pos")->fetchAll();
        ?>
        <h1>Таблица лидеров (MMR)</h1>
        <table class="leaderboard-table">
            <tr><th>Ранг</th><th>Игрок</th><th>Команда</th><th>MMR</th><th>Винрейт</th><th>Регион</th></tr>
            <?php foreach ($leaders as $l): ?>
                <tr>
                    <td><?php echo $l['rank_pos']; ?></td>
                    <td><?php echo htmlspecialchars($l['player_name']); ?></td>
                    <td><?php echo htmlspecialchars($l['team']); ?></td>
                    <td><?php echo number_format($l['mmr']); ?></td>
                    <td><?php echo $l['win_rate']; ?>%</td>
                    <td><?php echo htmlspecialchars($l['region']); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php break;

    case 'matches':
        $matches = $pdo->query("SELECT * FROM matches ORDER BY match_date DESC")->fetchAll();
        ?>
        <h1>Последние матчи</h1>
        <table class="leaderboard-table">
            <tr><th>Дата</th><th>Команда 1</th><th>Счёт</th><th>Команда 2</th><th>Турнир</th></tr>
            <?php foreach ($matches as $m): ?>
                <tr>
                    <td><?php echo $m['match_date']; ?></td>
                    <td><?php echo htmlspecialchars($m['team1']); ?></td>
                    <td><?php echo $m['score1'] . ':' . $m['score2']; ?></td>
                    <td><?php echo htmlspecialchars($m['team2']); ?></td>
                    <td><?php echo htmlspecialchars($m['tournament']); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php break;

    case 'tournaments':
        $tournaments = $pdo->query("SELECT * FROM tournaments ORDER BY start_date DESC")->fetchAll();
        ?>
        <h1>Турниры</h1>
        <table class="leaderboard-table">
            <tr><th>Название</th><th>Даты</th><th>Призовой фонд</th><th>Место</th><th>Статус</th></tr>
            <?php foreach ($tournaments as $t): ?>
                <tr>
                    <td><?php echo htmlspecialchars($t['name']); ?></td>
                    <td><?php echo $t['start_date'] . ' - ' . $t['end_date']; ?></td>
                    <td><?php echo $t['prize_pool'] ? '$' . number_format($t['prize_pool']) : 'неизвестно'; ?></td>
                    <td><?php echo htmlspecialchars($t['location']); ?></td>
                    <td><?php echo $t['status'] === 'upcoming' ? 'Предстоит' : ($t['status'] === 'completed' ? 'Завершён' : 'Идёт'); ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php break;

    case 'register':
        ?>
        <h1>Регистрация</h1>
        <?php if (!empty($errors)): ?><div class="error-box"><?php foreach ($errors as $e) echo "<p>$e</p>"; ?></div><?php endif; ?>
        <form method="post" class="auth-form">
            <input type="text" name="username" placeholder="Логин" required>
            <input type="email" name="email" placeholder="Email" required>
            <input type="password" name="password" placeholder="Пароль (мин. 6 символов)" required>
            <button type="submit" class="btn">Зарегистрироваться</button>
        </form>
        <p style="text-align:center">Уже есть аккаунт? <a href="?page=login">Войдите</a>.</p>
        <?php break;

    case 'login':
        ?>
        <h1>Вход</h1>
        <?php if (isset($loginError)): ?><div class="error-box"><p><?php echo $loginError; ?></p></div><?php endif; ?>
        <form method="post" class="auth-form">
            <input type="text" name="username" placeholder="Логин" required>
            <input type="password" name="password" placeholder="Пароль" required>
            <button type="submit" class="btn">Войти</button>
        </form>
        <p style="text-align:center">Нет аккаунта? <a href="?page=register">Зарегистрируйтесь</a>.</p>
        <?php break;

    case 'admin':
        if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
            echo "<p>Доступ запрещён.</p>";
            break;
        }
        ?>
        <h1>Панель администратора</h1>
        <?php if ($adminMsg): ?><div class="success-box"><p><?php echo $adminMsg; ?></p></div><?php endif; ?>

        <!-- НОВОСТИ -->
        <div class="admin-section">
            <h2><?php echo isset($editNews) ? 'Редактировать новость' : 'Добавить новость'; ?></h2>
            <form method="post">
                <input type="hidden" name="news_id" value="<?php echo $editNews['id'] ?? ''; ?>">
                <input type="text" name="title" placeholder="Заголовок" required value="<?php echo htmlspecialchars($editNews['title'] ?? ''); ?>">
                <textarea name="content" placeholder="Содержание" required><?php echo htmlspecialchars($editNews['content'] ?? ''); ?></textarea>
                <input type="text" name="image_url" placeholder="URL изображения" value="<?php echo htmlspecialchars($editNews['image_url'] ?? ''); ?>">
                <input type="text" name="source_url" placeholder="Источник" value="<?php echo htmlspecialchars($editNews['source_url'] ?? ''); ?>">
                <button type="submit" name="save_news" class="btn">Сохранить</button>
                <?php if (isset($editNews)): ?><a href="?page=admin" class="btn">Отмена</a><?php endif; ?>
            </form>
            <h3>Список новостей</h3>
            <table class="admin-table">
                <tr><th>ID</th><th>Заголовок</th><th>Дата</th><th>Действия</th></tr>
                <?php
                $allNews = $pdo->query("SELECT id, title, published_at FROM news ORDER BY published_at DESC")->fetchAll();
                foreach ($allNews as $item): ?>
                    <tr>
                        <td><?php echo $item['id']; ?></td>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo date('d.m.Y', strtotime($item['published_at'])); ?></td>
                        <td>
                            <a href="?page=admin&edit_news=<?php echo $item['id']; ?>">Ред.</a> |
                            <a href="?page=admin&delete_news=<?php echo $item['id']; ?>" onclick="return confirm('Удалить?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- ГЕРОИ -->
        <div class="admin-section">
            <h2>Обновить героя</h2>
            <form method="post">
                <select name="hero_id" required>
                    <?php
                    $allHeroes = $pdo->query("SELECT id, localized_name FROM heroes ORDER BY name")->fetchAll();
                    foreach ($allHeroes as $h) echo "<option value='{$h['id']}'>{$h['localized_name']}</option>";
                    ?>
                </select>
                <input type="number" step="0.01" name="win_rate" placeholder="Винрейт %" required>
                <input type="number" step="0.01" name="popularity" placeholder="Популярность %" required>
                <button type="submit" name="update_hero" class="btn">Обновить</button>
            </form>
        </div>

        <!-- КОНТРПИКИ -->
        <div class="admin-section">
            <h2>Добавить контрпик</h2>
            <form method="post">
                <select name="hero_id" required>
                    <option value="">Герой</option>
                    <?php foreach ($allHeroes as $h) echo "<option value='{$h['id']}'>{$h['localized_name']}</option>"; ?>
                </select>
                <select name="counter_id" required>
                    <option value="">Контрпик</option>
                    <?php foreach ($allHeroes as $h) echo "<option value='{$h['id']}'>{$h['localized_name']}</option>"; ?>
                </select>
                <input type="number" step="0.01" name="disadvantage" placeholder="Преимущество %" required>
                <button type="submit" name="add_counter" class="btn">Добавить</button>
            </form>
            <h3>Текущие контрпики</h3>
            <ul>
                <?php
                $allCounters = $pdo->query("SELECT cp.hero_id, cp.counter_id, h1.localized_name AS hero, h2.localized_name AS counter, cp.disadvantage FROM counter_picks cp JOIN heroes h1 ON cp.hero_id=h1.id JOIN heroes h2 ON cp.counter_id=h2.id ORDER BY disadvantage DESC LIMIT 30")->fetchAll();
                foreach ($allCounters as $c) {
                    echo "<li>{$c['hero']} ← {$c['counter']} (-{$c['disadvantage']}%) <a href='?page=admin&delete_counter&hero_id={$c['hero_id']}&counter_id={$c['counter_id']}'>Удалить</a></li>";
                }
                ?>
            </ul>
        </div>

        <!-- КОМАНДЫ TI -->
        <div class="admin-section">
            <h2><?php echo isset($editTeam) ? 'Редактировать команду' : 'Добавить команду'; ?></h2>
            <form method="post">
                <input type="hidden" name="team_id" value="<?php echo $editTeam['id'] ?? ''; ?>">
                <input type="text" name="team_name" placeholder="Название" required value="<?php echo htmlspecialchars($editTeam['team_name'] ?? ''); ?>">
                <input type="text" name="region" placeholder="Регион" required value="<?php echo htmlspecialchars($editTeam['region'] ?? ''); ?>">
                <select name="invite_type" required>
                    <option value="direct" <?php echo (isset($editTeam) && $editTeam['invite_type'] === 'direct') ? 'selected' : ''; ?>>Прямой инвайт</option>
                    <option value="qualifier" <?php echo (isset($editTeam) && $editTeam['invite_type'] === 'qualifier') ? 'selected' : ''; ?>>Квалификация</option>
                </select>
                <input type="text" name="logo_url" placeholder="URL логотипа" value="<?php echo htmlspecialchars($editTeam['logo_url'] ?? ''); ?>">
                <button type="submit" name="save_team" class="btn">Сохранить</button>
                <?php if (isset($editTeam)): ?><a href="?page=admin#teams" class="btn">Отмена</a><?php endif; ?>
            </form>
            <h3 id="teams">Список команд</h3>
            <table class="admin-table">
                <tr><th>ID</th><th>Название</th><th>Регион</th><th>Тип</th><th>Действия</th></tr>
                <?php
                $allTeams = $pdo->query("SELECT * FROM international_teams ORDER BY team_name")->fetchAll();
                foreach ($allTeams as $team): ?>
                    <tr>
                        <td><?php echo $team['id']; ?></td>
                        <td><?php echo htmlspecialchars($team['team_name']); ?></td>
                        <td><?php echo htmlspecialchars($team['region']); ?></td>
                        <td><?php echo $team['invite_type'] === 'direct' ? 'Инвайт' : 'Квал.'; ?></td>
                        <td>
                            <a href="?page=admin&edit_team=<?php echo $team['id']; ?>#teams">Ред.</a> |
                            <a href="?page=admin&delete_team=<?php echo $team['id']; ?>" onclick="return confirm('Удалить?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- ЛИДЕРЫ -->
        <div class="admin-section">
            <h2><?php echo isset($editLeader) ? 'Редактировать лидера' : 'Добавить лидера'; ?></h2>
            <form method="post">
                <input type="hidden" name="leader_id" value="<?php echo $editLeader['id'] ?? ''; ?>">
                <input type="number" name="rank_pos" placeholder="Ранг" required value="<?php echo htmlspecialchars($editLeader['rank_pos'] ?? ''); ?>">
                <input type="text" name="player_name" placeholder="Игрок" required value="<?php echo htmlspecialchars($editLeader['player_name'] ?? ''); ?>">
                <input type="text" name="team" placeholder="Команда" value="<?php echo htmlspecialchars($editLeader['team'] ?? ''); ?>">
                <input type="number" name="mmr" placeholder="MMR" required value="<?php echo htmlspecialchars($editLeader['mmr'] ?? ''); ?>">
                <input type="number" step="0.01" name="win_rate" placeholder="Винрейт %" required value="<?php echo htmlspecialchars($editLeader['win_rate'] ?? ''); ?>">
                <input type="text" name="region" placeholder="Регион" required value="<?php echo htmlspecialchars($editLeader['region'] ?? ''); ?>">
                <button type="submit" name="save_leader" class="btn">Сохранить</button>
                <?php if (isset($editLeader)): ?><a href="?page=admin#leaders" class="btn">Отмена</a><?php endif; ?>
            </form>
            <h3 id="leaders">Текущие лидеры</h3>
            <table class="admin-table">
                <tr><th>ID</th><th>Ранг</th><th>Игрок</th><th>MMR</th><th>Действия</th></tr>
                <?php
                $allLeaders = $pdo->query("SELECT * FROM leaderboard ORDER BY rank_pos")->fetchAll();
                foreach ($allLeaders as $l): ?>
                    <tr>
                        <td><?php echo $l['id']; ?></td>
                        <td><?php echo $l['rank_pos']; ?></td>
                        <td><?php echo htmlspecialchars($l['player_name']); ?></td>
                        <td><?php echo number_format($l['mmr']); ?></td>
                        <td>
                            <a href="?page=admin&edit_leader=<?php echo $l['id']; ?>#leaders">Ред.</a> |
                            <a href="?page=admin&delete_leader=<?php echo $l['id']; ?>" onclick="return confirm('Удалить?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- МАТЧИ -->
        <div class="admin-section">
            <h2><?php echo isset($editMatch) ? 'Редактировать матч' : 'Добавить матч'; ?></h2>
            <form method="post">
                <input type="hidden" name="match_id" value="<?php echo $editMatch['id'] ?? ''; ?>">
                <input type="text" name="team1" placeholder="Команда 1" required value="<?php echo htmlspecialchars($editMatch['team1'] ?? ''); ?>">
                <input type="text" name="team2" placeholder="Команда 2" required value="<?php echo htmlspecialchars($editMatch['team2'] ?? ''); ?>">
                <input type="number" name="score1" placeholder="Счёт 1" required value="<?php echo htmlspecialchars($editMatch['score1'] ?? ''); ?>">
                <input type="number" name="score2" placeholder="Счёт 2" required value="<?php echo htmlspecialchars($editMatch['score2'] ?? ''); ?>">
                <input type="text" name="tournament" placeholder="Турнир" required value="<?php echo htmlspecialchars($editMatch['tournament'] ?? ''); ?>">
                <input type="date" name="match_date" required value="<?php echo htmlspecialchars($editMatch['match_date'] ?? ''); ?>">
                <button type="submit" name="save_match" class="btn">Сохранить</button>
                <?php if (isset($editMatch)): ?><a href="?page=admin#matches" class="btn">Отмена</a><?php endif; ?>
            </form>
            <h3 id="matches">Список матчей</h3>
            <table class="admin-table">
                <tr><th>ID</th><th>Дата</th><th>Команды</th><th>Счёт</th><th>Турнир</th><th>Действия</th></tr>
                <?php
                $allMatches = $pdo->query("SELECT * FROM matches ORDER BY match_date DESC")->fetchAll();
                foreach ($allMatches as $m): ?>
                    <tr>
                        <td><?php echo $m['id']; ?></td>
                        <td><?php echo $m['match_date']; ?></td>
                        <td><?php echo htmlspecialchars($m['team1'] . ' - ' . $m['team2']); ?></td>
                        <td><?php echo $m['score1'] . ':' . $m['score2']; ?></td>
                        <td><?php echo htmlspecialchars($m['tournament']); ?></td>
                        <td>
                            <a href="?page=admin&edit_match=<?php echo $m['id']; ?>#matches">Ред.</a> |
                            <a href="?page=admin&delete_match=<?php echo $m['id']; ?>" onclick="return confirm('Удалить?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- ТУРНИРЫ -->
        <div class="admin-section">
            <h2><?php echo isset($editTournament) ? 'Редактировать турнир' : 'Добавить турнир'; ?></h2>
            <form method="post">
                <input type="hidden" name="tournament_id" value="<?php echo $editTournament['id'] ?? ''; ?>">
                <input type="text" name="name" placeholder="Название" required value="<?php echo htmlspecialchars($editTournament['name'] ?? ''); ?>">
                <input type="date" name="start_date" required value="<?php echo htmlspecialchars($editTournament['start_date'] ?? ''); ?>">
                <input type="date" name="end_date" required value="<?php echo htmlspecialchars($editTournament['end_date'] ?? ''); ?>">
                <input type="number" step="0.01" name="prize_pool" placeholder="Призовой фонд (оставьте пустым, если неизвестно)" value="<?php echo htmlspecialchars($editTournament['prize_pool'] ?? ''); ?>">
                <input type="text" name="location" placeholder="Место проведения" required value="<?php echo htmlspecialchars($editTournament['location'] ?? ''); ?>">
                <select name="status" required>
                    <option value="upcoming" <?php echo (isset($editTournament) && $editTournament['status'] === 'upcoming') ? 'selected' : ''; ?>>Предстоит</option>
                    <option value="ongoing" <?php echo (isset($editTournament) && $editTournament['status'] === 'ongoing') ? 'selected' : ''; ?>>Идёт</option>
                    <option value="completed" <?php echo (isset($editTournament) && $editTournament['status'] === 'completed') ? 'selected' : ''; ?>>Завершён</option>
                </select>
                <button type="submit" name="save_tournament" class="btn">Сохранить</button>
                <?php if (isset($editTournament)): ?><a href="?page=admin#tournaments" class="btn">Отмена</a><?php endif; ?>
            </form>
            <h3 id="tournaments">Список турниров</h3>
            <table class="admin-table">
                <tr><th>ID</th><th>Название</th><th>Даты</th><th>Призовые</th><th>Статус</th><th>Действия</th></tr>
                <?php
                $allTournaments = $pdo->query("SELECT * FROM tournaments ORDER BY start_date DESC")->fetchAll();
                foreach ($allTournaments as $t): ?>
                    <tr>
                        <td><?php echo $t['id']; ?></td>
                        <td><?php echo htmlspecialchars($t['name']); ?></td>
                        <td><?php echo $t['start_date'] . ' - ' . $t['end_date']; ?></td>
                        <td><?php echo $t['prize_pool'] ? '$' . number_format($t['prize_pool']) : 'неизвестно'; ?></td>
                        <td><?php echo $t['status'] === 'upcoming' ? 'Предстоит' : ($t['status'] === 'completed' ? 'Завершён' : 'Идёт'); ?></td>
                        <td>
                            <a href="?page=admin&edit_tournament=<?php echo $t['id']; ?>#tournaments">Ред.</a> |
                            <a href="?page=admin&delete_tournament=<?php echo $t['id']; ?>" onclick="return confirm('Удалить?')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php break;

    default:
        echo "<p>Страница не найдена.</p>";
}
?>
</main>
<footer>
    <div class="container">
        <p>© 2026 FDOTA. Данные собраны с <a href="https://ru.dotabuff.com/" target="_blank">Dotabuff</a>.</p>
        <p>Dota 2 — торговая марка Valve Corporation.</p>
    </div>
</footer>
</body>
</html>