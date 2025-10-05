<?php
require_once "db_config.php";

$masjidId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$masjid = null;
$timings = [];
$logoPath = '';
if ($masjidId > 0) {
    $sqlMasjid = "SELECT id, masjid_name, street_address, city, state, logo_path FROM masjids WHERE id = ?";
    $stmt = $pdo->prepare($sqlMasjid);
    $stmt->execute([$masjidId]);
    $masjid = $stmt->fetch();
    if ($masjid)
        $logoPath = $masjid['logo_path'] ?? '';

    $sqlTimings = "SELECT prayer_name, azan_time, jamaat_time FROM masjid_timings WHERE masjid_id = ? ORDER BY id ASC";
    $stmt2 = $pdo->prepare($sqlTimings);
    $stmt2->execute([$masjidId]);
    $timings = $stmt2->fetchAll();
}

function convertTo24Hour($prayer, $time)
{
    $parts = explode(':', $time);
    $hour = intval($parts[0]);
    $minute = intval($parts[1]);
    $second = intval($parts[2] ?? 0);
    if (strtolower($prayer) !== 'fajr' && $hour < 12)
        $hour += 12;
    return sprintf('%02d:%02d:%02d', $hour, $minute, $second);
}

$jamaatEvents = [];
foreach ($timings as $row) {
    $jamaatEvents[] = ['name' => $row['prayer_name'] . ' Azan', 'time' => convertTo24Hour($row['prayer_name'], $row['azan_time'])];
    $jamaatEvents[] = ['name' => $row['prayer_name'] . ' Jamaat', 'time' => convertTo24Hour($row['prayer_name'], $row['jamaat_time'])];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masjid Timings</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Krona+One&display=swap">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css"/>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Krona One', sans-serif;
            background: #bac0c9;
            display: flex;
            justify-content: center;
            padding: 20px;
        }

        .container {
            display: grid;
            grid-template-columns: 1.4fr 1.6fr;
            gap: 20px;
            width: 100%;
            max-width: 1400px;
        }

        .left-panel {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .logo-name {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            position: relative;
            box-shadow: 2px 2px 5px rgba(0, 0, 0, 0.2);
            /* background-color: #ccbfbfff; */

            width: 100%;
        }

        .logo img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: 50%;
        }

        .mosque-info h1 {
            font-size: 1.3em;
        }

        .mosque-info p {
            font-size: 1em;
            color: #333;
        }

        .digital-clock {
            text-align: center;
            margin-bottom: 20px;
            position: relative;
            left: -10%;
        }

        #time {
            font-size: 3em;
            font-weight: bold;
        }

        #date,
        #hijri {
            font-size: 0.9em;
            margin-top: 5px;
        }

        .salah-time {
            width: 85%;
            margin-top: 20px;
            position: relative;
            left: -5%;
            top: -3%;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            box-shadow: 5px 5px 10px rgba(0, 0, 0, 0.2);
            border-radius: 10px;
            overflow: hidden;
        }

        thead {
            background: #333446;
            color: white;
            text-align: center;
        }

        thead th {
            font-size: 1.5em;
            padding: 10px;
        }

        tbody td {
            background: #e2eaf7;
            text-align: center;
            padding: 10px;
            border-bottom: 1px solid #aca4a4;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .prayer.current {
            background: #fffa91;
            font-weight: bold;
        }

        .prayer.next {
            background: #a0ffd4;
        }

        .prayer.previous {
            background: #f0d0d0;
        }

        .fab {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: #2e7d6d;
            position: fixed;
            bottom: 5%;
            right: 5%;
            border: none;
            cursor: pointer;
            z-index: 1000;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.3);
        }

        .fab:hover {
            transform: scale(1.08);
            box-shadow: 0 6px 12px rgba(0,0,0,0.25);
        }

        .backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(5px);
            z-index: 1001;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s, visibility 0.3s;
        }

        .backdrop.active {
            opacity: 1;
            visibility: visible;
        }

        .floating-screen {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-150%, -50%);
            width: 800px;
            min-height: 500px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
            z-index: 1002;
            padding: 20px;
            opacity: 0;
            visibility: hidden;
            transition: transform 0.3s, opacity 0.3s, visibility 0.3s;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .floating-screen.active {
            transform: translate(-50%, -50%);
            opacity: 1;
            visibility: visible;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 30px;
            height: 30px;
            border: none;
            background: transparent;
            font-size: 24px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            color: #666;
        }

        .close-btn:hover {
            background: #f0f0f0;
        }

        .content-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 30px;
        }

        .content-div {
            width: 300px;
            height: 100px;
            background-color: #4CAF50;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .content-div:nth-child(2) {
            background: #2196F3;
        }

        .right-panel {
            /* background: #ddd; */
            min-height: 480px;
            border-radius: 10px;
        }

        .countdown {
            text-align: center;
            margin: 15px 0;
            position: relative;
            left: -3.5%;
            top: -1%;
            width: 100%;
            height:40px;
            display:flex;
            justify-content:space-around;
            align-items: center;
        

        #countdown-timer {
            /* font-size: 1.7em; */
            color: #1d3a68;
            font-weight: 900;
            /* width: 120%; */
        }
        #countdown-time {
            /* font-size: 1.7em; */
            color: #1d3a68;
            font-weight: 900;
            width: 40%;
            margin-left: 20px;
            position: relative;
            left:-50px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="left-panel">
            <div class="logo-name">
                <div class="logo">
                    <?php $displayLogo = !empty($logoPath) ? $logoPath : 'assets/default-logo.png'; ?>
                    <img src="<?= htmlspecialchars($displayLogo) ?>" class="logo-img" alt="Masjid Logo">
                </div>
                <div class="mosque-info">
                    <h1 id="masjid-name"><?= $masjid ? htmlspecialchars($masjid['masjid_name']) : 'Masjid Not Found' ?>
                    </h1>
                    <p id="masjid-address"><?= $masjid ? htmlspecialchars($masjid['street_address']) : '' ?></p>
                </div>
            </div>

            <div class="digital-clock">
                <div id="time">00:00:00</div>
                <h6 id="hijri"></h6>
                <h6 id="date"></h6>
            </div>

            <div class="countdown">
                <h1 id="countdown-timer">Loading...</h1>
                <h1 id="countdown-time"></h1>
            </div>

            <div class="salah-time">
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
                            <tr class="prayer" id="<?= strtolower($row['prayer_name']) ?>">
                                <td><?= htmlspecialchars($row['prayer_name']) ?></td>
                                <td><?= date('H:i', strtotime($row['azan_time'])) ?></td>
                                <td><?= date('H:i', strtotime($row['jamaat_time'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="right-panel"></div>
    </div>

    <button class="fab" id="switch-screen"></button>
    <div class="backdrop" id="backdrop"></div>
    <div class="floating-screen" id="floating-screen">
        <button class="close-btn" id="close-btn">&times;</button>
        <div class="content-container">
            <div class="content-div"><a href="time_screen-2.php" style="color:white;text-decoration:none;">Go to Time
                    Screen</a></div>
            <div class="content-div"><a href="#" style="color:white;text-decoration:none;">Another Option</a></div>
        </div>
    </div>

    <script>
        let events = <?= json_encode($jamaatEvents) ?>;
        let eventIndex = 0;
        let countdownInterval;

        // Digital Clock
        function updateClock() {
            const now = new Date();
            document.getElementById("time").textContent = now.toLocaleTimeString('en-US', { hour12: false });
            document.getElementById("date").textContent = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        }
        setInterval(updateClock, 1000);
        updateClock();

        // FAB
        const fabBtn = document.getElementById('switch-screen');
        const backdrop = document.getElementById('backdrop');
        const floatingScreen = document.getElementById('floating-screen');
        const closeBtn = document.getElementById('close-btn');
        fabBtn.addEventListener('click', () => { backdrop.classList.add('active'); floatingScreen.classList.add('active'); });
        closeBtn.addEventListener('click', () => { backdrop.classList.remove('active'); floatingScreen.classList.remove('active'); });
        backdrop.addEventListener('click', () => { backdrop.classList.remove('active'); floatingScreen.classList.remove('active'); });

        // Countdown Functions
        function getEventDate(timeStr) {
            let now = new Date();
            let [h, m, s] = timeStr.split(":").map(Number);
            let eventDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, s);
            if (eventDate <= now) eventDate.setDate(eventDate.getDate() + 0);
            return eventDate;
        }

        function getNextEventIndex() {
            let now = new Date();
            for (let i = 0; i < events.length; i++) {
                if (getEventDate(events[i].time) > now) return i;
            }
            return 0;
        }

        function startCountdown() {
            clearInterval(countdownInterval);
            eventIndex = getNextEventIndex();
            countdownInterval = setInterval(() => {
                let now = new Date().getTime();
                let eventTime = getEventDate(events[eventIndex].time).getTime();
                let distance = eventTime - now;
                let h = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                let m = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                let s = Math.floor((distance % (1000 * 60)) / 1000);
                let display = events[eventIndex].name + " in ";
                let timeStr = "";
                if (h > 0) timeStr += h + "h ";
                if (m > 0 || h > 0) timeStr += m + "min ";
                timeStr += s + "s";
                
                document.getElementById("countdown-timer").innerHTML = display;
                document.getElementById("countdown-time").innerHTML = timeStr;
                if (distance < 0) {
                    clearInterval(countdownInterval);
                    document.getElementById("countdown-timer").innerHTML = events[eventIndex].name + " has started!";
                    setTimeout(() => { eventIndex = (eventIndex + 1) % events.length; startCountdown(); }, 5000);
                }
            }, 1000);
        }

        // Prayer Labels Highlight
        function updatePrayerLabels() {
            let now = new Date();
            let currentIndex = -1;
            for (let i = 0; i < events.length; i++) {
                let [h, m, s] = events[i].time.split(":").map(Number);
                let eventTime = new Date(); eventTime.setHours(h, m, s);
                if (eventTime > now) { currentIndex = i - 1; break; }
            }
            if (currentIndex < 0) currentIndex = events.length - 1;
            let currentPrayer = events[currentIndex].name.split(" ")[0].toLowerCase();
            let nextPrayer = events[(currentIndex + 1) % events.length].name.split(" ")[0].toLowerCase();
            let prevPrayer = events[(currentIndex - 1 + events.length) % events.length].name.split(" ")[0].toLowerCase();
            document.querySelectorAll(".prayer").forEach(el => el.className = "prayer");
            if (document.getElementById(currentPrayer)) document.getElementById(currentPrayer).classList.add("current");
            if (document.getElementById(nextPrayer)) document.getElementById(nextPrayer).classList.add("next");
            if (document.getElementById(prevPrayer)) document.getElementById(prevPrayer).classList.add("previous");
        }

        startCountdown();
        updatePrayerLabels();
        setInterval(updatePrayerLabels, 60000);

        // Hijri Date
        const hijriMonths = { "Muharram": "Muharram", "Šafar": "Safar", "Rabīʿ al-awwal": "Rabi al-Awwal", "Rabīʿ al-thānī": "Rabi us-sani", "Jumādā al-ūlá": "Jumadi al-Awwal", "Jumādā al-ākhirah": "Jumadi us-sani", "Rajab": "Rajab", "Shaʿbān": "Sha'ban", "Ramaḍān": "Ramazan", "Shawwāl": "Shawwal", "Dhū al-Qaʿdah": "Zhul-Qi'dah", "Dhū al-Ḥijjah": "Zhul-Hijjah" };

        function hijriDate(maghribTimeStr) {
            const now = new Date();
            const [h, m, s] = maghribTimeStr.split(":").map(Number);
            let maghrib = new Date(); maghrib.setHours(h, m, s, 0);
            const hijriDateFor = (now.getTime() >= maghrib.getTime()) ? new Date(now.getTime() + 24 * 60 * 60 * 1000) : now;
            const day = String(hijriDateFor.getDate()).padStart(2, "0");
            const month = String(hijriDateFor.getMonth() + 1).padStart(2, "0");
            const year = hijriDateFor.getFullYear();
            fetch(`https://api.aladhan.com/v1/gToH?date=${day}-${month}-${year}`)
                .then(res => res.json())
                .then(data => {
                    let month_hijri = hijriMonths[data.data.hijri.month.en];
                    document.getElementById("hijri").innerText = `${data.data.hijri.day} ${month_hijri} ${data.data.hijri.year}`;
                });
        }

        if (events[3]) hijriDate(events[3].time);
        setInterval(() => { if (events[3]) hijriDate(events[3].time); }, 60 * 60 * 1000);
    </script>
</body>

</html>