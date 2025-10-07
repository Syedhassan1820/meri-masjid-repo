<?php
// Connect to DB
require_once "db_config.php";

$masjidId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$masjid = null;
$timings = [];
$logoPath = '';
if ($masjidId > 0) {
    // 1) Fetch masjid info
    $sqlMasjid = "SELECT id, masjid_name, street_address, city, state, logo_path 
                  FROM masjids 
                  WHERE id = ?";
    $stmt = $pdo->prepare($sqlMasjid);
    $stmt->execute([$masjidId]);
    $masjid = $stmt->fetch();
    if ($masjid) {
        $logoPath = $masjid['logo_path'] ?? '';
    }

    // 2) Fetch prayer timings
    $sqlTimings = "SELECT prayer_name, azan_time, jamaat_time, tomorrow_time 
                   FROM masjid_timings 
                   WHERE masjid_id = ? 
                   ORDER BY id ASC";
    $stmt2 = $pdo->prepare($sqlTimings);
    $stmt2->execute([$masjidId]);
    $timings = $stmt2->fetchAll();
}

// Convert to 24-hour format
function convertTo24Hour($prayer, $time) {
    $parts = explode(':', $time);
    $hour = intval($parts[0]);
    $minute = intval($parts[1]);
    $second = intval($parts[2] ?? 0);

    // Only Fajr is AM, all others PM if < 12
    if (strtolower($prayer) !== 'fajr' && $hour < 12) {
        $hour += 12;
    }

    return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
}


    // Prepare Jamaat events
    $jamaatEvents = [];

    foreach ($timings as $row) {
        $jamaatEvents[] = [
            'name' => $row['prayer_name'] . ' Azan',
            'time' => convertTo24Hour($row['prayer_name'], $row['azan_time'])
        ];
        $jamaatEvents[] = [
            'name' => $row['prayer_name'] . ' Jamaat',
            'time' => convertTo24Hour($row['prayer_name'], $row['jamaat_time'])
        ];
    }

    // Sort the events by time (HH:MM:SS) so they are chronological when sent to the client
    usort($jamaatEvents, function($a, $b) {
        $ta = array_map('intval', explode(':', $a['time']));
        $tb = array_map('intval', explode(':', $b['time']));
        $sa = $ta[0]*3600 + $ta[1]*60 + ($ta[2] ?? 0);
        $sb = $tb[0]*3600 + $tb[1]*60 + ($tb[2] ?? 0);
        return $sa <=> $sb;
    });

?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="author" content="Jomdeveloper">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <!-- <link href="css/style.css" rel="stylesheet"> -->
    <link rel="stylesheet" href="timing_screen.css">
    <!-- <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css"/> -->
    <title>Timing Screen</title>
    <!-- <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Alkatra:wght@400..700&family=Chau+Philomene+One:ital@0;1&display=swap"
        rel="stylesheet"> -->
    <style>
        #clock-container-2 {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 350px;
            width: 350px;
            margin-left: 50%;
            transform: translate(-50%, 0);
        }

        .clock {
            position: relative;
            width: 350px;
            height: 350px;
            background: transparent;
            /* Transparent clock background */
            border-radius: 50%;
            overflow: hidden;
        }

        .clock-face {
            position: absolute;
            width: 100%;
            height: 100%;
        }

        .dot {
            position: absolute;
            width: 100%;
            height: 100%;
            text-align: center;
        }

        .dot1 {
            transform: rotate(30deg);
        }

        .dot2 {
            transform: rotate(60deg);
        }

        .dot3 {
            transform: rotate(90deg);
        }

        /* Right */
        .dot4 {
            transform: rotate(120deg);
        }

        .dot5 {
            transform: rotate(150deg);
        }

        .dot6 {
            transform: rotate(180deg);
        }

        /* Bottom */
        .dot7 {
            transform: rotate(210deg);
        }

        .dot8 {
            transform: rotate(240deg);
        }

        .dot9 {
            transform: rotate(270deg);
        }

        /* Left */
        .dot10 {
            transform: rotate(300deg);
        }

        .dot11 {
            transform: rotate(330deg);
        }

        .dot12 {
            transform: rotate(0deg);
        }

        /* Top */

        .dot div {
            position: absolute;
            top: 10px;
            left: 50%;
            transform: translateX(-50%);
            background: #333446;
            /* Dark bronze */
            border-radius: 50%;
        }

        /* Smaller dots for non-cardinal positions */
        .dot1 div,
        .dot2 div,
        .dot4 div,
        .dot5 div,
        .dot7 div,
        .dot8 div,
        .dot10 div,
        .dot11 div {
            width: 12px;
            height: 12px;
            box-shadow: 0 0 5px rgba(168, 107, 47, 0.6);
        }

        /* Larger dots for cardinal positions (12, 3, 6, 9) */
        .dot3 div,
        .dot6 div,
        .dot9 div,
        .dot12 div {
            width: 18px;
            height: 18px;

            box-shadow: 0 0 5px rgba(168, 107, 47, 0.6);
        }

        .hand {
            position: absolute;
            bottom: 50%;
            left: 50%;
            transform-origin: bottom;
        }

        .hour-hand {
            width: 10px;
            height: 80px;
            background: #3E3F29;
            /* Dark bronze */
            clip-path: polygon(16.67% 0, 60% 0, 100% 100%, 0% 100%);
            /* Outer tip 5px, base 6px */
            transform: translateX(-50%) rotate(0deg);
        }

        .minute-hand {
            width: 8px;
            height: 110px;
            background: #154D71;
            /* Slightly lighter bronze */
            clip-path: polygon(25% 0, 75% 0, 100% 100%, 0% 100%);
            /* Outer tip 3px, base 4px */
            transform: translateX(-50%) rotate(0deg);
        }

        .second-hand {
            width: 6px;
            height: 130px;
            background: #ff0000;
            /* Red */
            transform: translateX(-50%) rotate(0deg);
            clip-path: polygon(25% 0, 75% 0, 100% 100%, 0% 100%);
            border-radius: 5px;
        }

        .center-circle {
            position: absolute;
            width: 12px;
            height: 12px;
            background: #f1f3f1;
            border: 2px solid #080800ff;
            /* Dark bronze border */
            border-radius: 50%;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .islamic-pattern {
            position: absolute;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1), transparent);
            pointer-events: none;
            opacity: 0.5;
        }

        .arabic-text {
            position: absolute;
            top: 30%;
            /* Moved downward */
            left: 50%;
            /* Moved leftward */
            transform: translate(-50%, -50%);
            font-size: 25px;
            /* Slightly smaller for shorter text */
            color: #080300;
            /* Dark bronze to match dots */
            opacity: 0.8;
            /* Semi-transparent to blend with pattern */
            pointer-events: none;
            text-align: center;
            white-space: nowrap;
        }

        .logo-name {
            width: 500px;
            height: 110px;
            display: flex;
            justify-content: space-evenly;
            align-items: center;
            gap: 20px;
        }

        .logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: #45d5daff;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: 0.1px 0.1px 10px rgba(0, 0, 0, 0.3);


        }

        .logo .logo-img {
                width: 85%;
                height: 85%;
                border-radius: 50%;

            }

        .mosque-info {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 10px;
            position: relative;
            top: 25%;
            transform: translateY(-50%);
        }
    </style>
</head>

<body class="no-navbar">
    
    <div class="container">
        <div class="clock-container">
            <div class="logo-name">
                <div class="logo">
                    <?php
                    // If logoPath is a URL, it will display; if it's a local file path and you want to ensure it exists,
                    // you can check file_exists(__DIR__ . '/' . $logoPath) depending on how paths are stored.
                    $displayLogo = !empty($logoPath) ? $logoPath : 'assets/default-logo.png';
                    ?>
                    <img src="<?= htmlspecialchars($displayLogo) ?>" class="logo-img" alt="Masjid Logo">
                </div>

                <div class="mosque-info">
                    <h1 id="masjid-name"><?= $masjid ? htmlspecialchars($masjid['masjid_name']) : 'Masjid Not Found' ?>
                    </h1>
                    <p id="masjid-address"><?= $masjid ? htmlspecialchars($masjid['street_address']) : '' ?></p>
                </div>
            </div>

            <!-- Clock Design -->
            <!-- <div class="clock">
            
                <div class="hour-hand" id="hour-hand"></div>
                <div class="minute-hand" id="minute-hand"></div>
                <div class="second-hand" id="second-hand"></div>
                <div class="center-dot"></div>

               
                <div class="dot" style="--angle:0deg;"></div>
                <div class="dot" style="--angle:30deg;"></div>
                <div class="dot" style="--angle:60deg;"></div>
                <div class="dot" style="--angle:90deg;"></div>
                <div class="dot" style="--angle:120deg;"></div>
                <div class="dot" style="--angle:150deg;"></div>
                <div class="dot" style="--angle:180deg;"></div>
                <div class="dot" style="--angle:210deg;"></div>
                <div class="dot" style="--angle:240deg;"></div>
                <div class="dot" style="--angle:270deg;"></div>
                <div class="dot" style="--angle:300deg;"></div>
                <div class="dot" style="--angle:330deg;"></div>

                
                <div class="prayer" id="fajr" style="--angle:60deg;">Fajr</div>
                <div class="prayer" id="zuhr" style="--angle:90deg;">Zuhr</div>
                <div class="prayer" id="asr" style="--angle:150deg;">Asr</div>
                <div class="prayer" id="maghrib" style="--angle:210deg;">Maghrib</div>
                <div class="prayer" id="isha" style="--angle:270deg;">Isha</div>
            </div> -->

            <div id="clock-container-2">
                <div class="clock">
                    <div class="islamic-pattern"></div>
                    <div class="arabic-text shiny-text">المهدي الموعود<sup style="font-size: 10px;">ع</sup>
                    </div>
                    <div class="clock-face">
                        <div class="dot dot1">
                            <div></div>
                        </div>
                        <div class="dot dot2">
                            <div></div>
                        </div>
                        <div class="dot dot3">
                            <div></div>
                        </div>
                        <div class="dot dot4">
                            <div></div>
                        </div>
                        <div class="dot dot5">
                            <div></div>
                        </div>
                        <div class="dot dot6">
                            <div></div>
                        </div>
                        <div class="dot dot7">
                            <div></div>
                        </div>
                        <div class="dot dot8">
                            <div></div>
                        </div>
                        <div class="dot dot9">
                            <div></div>
                        </div>
                        <div class="dot dot10">
                            <div></div>
                        </div>
                        <div class="dot dot11">
                            <div></div>
                        </div>
                        <div class="dot dot12">
                            <div></div>
                        </div>
                        <div class="hand hour-hand"></div>
                        <div class="hand minute-hand"></div>
                        <div class="hand second-hand"></div>
                        <div class="center-circle"></div>
                    </div>
                </div>

                <script>
                    const hourHand = document.querySelector('.hour-hand');
                    const minuteHand = document.querySelector('.minute-hand');
                    const secondHand = document.querySelector('.second-hand');

                    function setClock() {
                        const now = new Date();
                        const seconds = now.getSeconds() + now.getMilliseconds() / 1000; // fractional seconds
                        const minutes = now.getMinutes() + seconds / 60;
                        const hours = now.getHours() % 12 + minutes / 60;

                        // Convert to degrees
                        const secondsDeg = seconds * 6; // 360/60
                        const minutesDeg = minutes * 6; // 360/60
                        const hoursDeg = hours * 30; // 360/12

                        hourHand.style.transform = `translateX(-50%) rotate(${hoursDeg}deg)`;
                        minuteHand.style.transform = `translateX(-50%) rotate(${minutesDeg}deg)`;
                        secondHand.style.transform = `translateX(-50%) rotate(${secondsDeg}deg)`;
                    }

                    // Set immediately on page load
                    setClock();

                    // Update every 50ms for smooth second-hand movement
                    setInterval(setClock, 50);
                </script>

            </div>

            <div class="digital-clock" id="digital-clock">
                <div id="time"></div>
                <h6 id="date"></h6>
                <h3 id="hijri"></h3>
            </div>
        </div>
        <div class="salah-time">
            <div class="countdown">
                <h1 id="countdown-timer">Zuhr Azan in 2h 37min</h1>
            </div>
            <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Namaz</th>
                        <th>Azan</th>
                        <th>Jamaat</th>
                    </tr>
                </thead>
                <tbody id="table-body">
                    <?php foreach ($timings as $row): ?>
                        <?php if (strtolower($row['prayer_name']) === 'jumah') continue; // client JS will show Jumah on Fridays ?>
                        <tr>
                            <td><?= htmlspecialchars($row['prayer_name']) ?></td>
                            <td><?= date(format: 'H:i', timestamp: strtotime(datetime: $row['azan_time'])) ?></td>
                            <td><?= date(format: 'H:i', timestamp: strtotime(datetime: $row['jamaat_time'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
            
        </div>
    </div>

    
    <script>
        const events = <?= json_encode($jamaatEvents) ?>;
        const timings = <?= json_encode($timings) ?>;
        console.log('events', events);
        console.log('timings', timings);
    </script>


    <script type="text/javascript" src="timescript.js"></script>
    <script>
        // const venTime = getEventDate(events[3].time);
        // const today = new Date();
        // const tomorrow = new Date(today);
        // tomorrow.setDate(today.getDate() + 1);
        
        // const dayOfMonth = tomorrow.getDate(); // integer
        // console.log(dayOfMonth); // 2

        const hijriMonths = {
            "Muharram": "Muharram",
            "Šafar": "Safar",
            "Rabīʿ al-awwal": "Rabi al-Awwal",
            "Rabīʿ al-thānī": "Rabi al-Akhir",
            "Jumādā al-ūlá": "Jumadi al-Awwal",
            "Jumādā al-ākhirah": "Jumadi al-Akhir",
            "Rajab": "Rajab",
            "Shaʿbān": "Sha'ban",
            "Ramaḍān": "Ramazan",
            "Shawwāl": "Shawwal",
            "Dhū al-Qaʿdah": "Zhul-Qi'dah",
            "Dhū al-Ḥijjah": "Zhul-Hijjah"
        }
        // let now = new Date();
        // let maghribTime => venTime;
        // let [h, m, s] = "18:53:00".split(":"); // Example Maghrib from DB
        // maghribTime.setHours(parseInt(h), parseInt(m), parseInt(s));

        // let hijriDateFor = now >= maghribTime ? new Date(now.getTime() + 24 * 60 * 60 * 1000) : now;


        let hijriDate = (maghribTimeStr) => {
            // Create Date object for today's Maghrib
            const now = new Date();
            const maghrib = new Date();
            const [h, m, s] = maghribTimeStr.split(":").map(Number);
            maghrib.setHours(h, m, s, 0);
            console.log(maghrib.getHours());
            console.log(now.getHours());
            // If current time >= Maghrib, use tomorrow's date
            const hijriDateFor = now.getHours() >= maghrib.getHours() ? new Date(now.getTime() + 24 * 60 * 60 * 1000) : now;
            console.log(`hijriDateFor: ${hijriDateFor}`);
            const day = String(hijriDateFor.getDate()).padStart(2, "0");
            const month = String(hijriDateFor.getMonth() + 1).padStart(2, "0"); // 0-based months
            const year = hijriDateFor.getFullYear();
            fetch(`https://api.aladhan.com/v1/gToH?date=${day}-${month}-${year}`)
                .then(res => res.json())
                .then(data => {
                    month_hijri = hijriMonths[data.data.hijri.month.en];
                    document.getElementById("hijri").innerText =
                        `${ data.data.hijri.day - 1 } ${ month_hijri } ${ data.data.hijri.year }`;

                });
        }

    
        hijriDate(events[3].time);

        setInterval(() => {
            hijriDate(events[3].time); 
        }, 60 * 60 * 1000); // Update every hour    

    </script>


    <!-- FAB Button -->
    <button class="fab" id="switch-screen" aria-label="Switch screen">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <path d="M16 3l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M20 7H9a4 4 0 0 0-4 4v1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M8 21l-4-4 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M4 17h11a4 4 0 0 0 4-4v-1" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>

    <!-- Backdrop and Floating Screen -->
    <div class="backdrop" id="backdrop"></div>
    <div class="floating-screen" id="floating-screen" role="dialog" aria-modal="true" aria-labelledby="switchTitle">
        <div class="switch-header">
            <div>
                <div id="switchTitle" class="switch-title">Switch timing screen</div>
                <div class="switch-sub">Choose a layout</div>
            </div>
            <button class="close-btn" id="close-btn" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <path d="M18 6L6 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6 6l12 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>
        <div class="content-container">
            <div class="content-card">
                <div class="icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <rect x="3" y="3" width="8" height="8" stroke="currentColor" stroke-width="1.4" rx="1"/>
                        <rect x="13" y="3" width="8" height="8" stroke="currentColor" stroke-width="1.4" rx="1"/>
                        <rect x="3" y="13" width="8" height="8" stroke="currentColor" stroke-width="1.4" rx="1"/>
                        <rect x="13" y="13" width="8" height="8" stroke="currentColor" stroke-width="1.4" rx="1"/>
                    </svg>
                </div>
                <div>Modern timetable (Screen 2)</div>
                <a href="time_screen-2.php?id=<?= $masjidId ?>">Go to Screen 2</a>
            </div>
            <div class="content-card">
                <div class="icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.4"/>
                        <path d="M12 7v6l4 2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div>Classic analog + table</div>
                <a href="timing_screen.php?id=<?= $masjidId ?>">Stay on Screen 1</a>
            </div>
        </div>
    </div>

    <script>
        const fabBtn = document.getElementById('switch-screen');
        const backdrop = document.getElementById('backdrop');
        const floatingScreen = document.getElementById('floating-screen');
        const closeBtn = document.getElementById('close-btn');

        // Open floating screen
        fabBtn.addEventListener('click', () => {
            backdrop.classList.add('active');
            floatingScreen.classList.add('active');
        });

        // Close floating screen
        function closeScreen() {
            backdrop.classList.remove('active');
            floatingScreen.classList.remove('active');
        }

        closeBtn.addEventListener('click', closeScreen);
        backdrop.addEventListener('click', closeScreen);
    </script>
    </body>

    </html>