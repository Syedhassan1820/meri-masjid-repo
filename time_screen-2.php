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
    <title>Meri Masjid - Time Display</title>
    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700&family=Pacifico&display=swap" rel="stylesheet">
    
    <!-- Icon Font Stylesheet -->
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.15.4/css/all.css"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    
    <!-- Bootstrap Stylesheet -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Template Stylesheet -->
    <link href="css/style.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Open Sans', sans-serif;
            background: var(--mm-bg);
            color: var(--mm-text);
            min-height: 100vh;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
        }

        .main-container {
            display: grid;
            grid-template-columns: 0.8fr 1.2fr;
            gap: 20px;
            padding: 15px;
            height: 100vh;
            max-width: 1600px;
            margin: 0 auto;
            overflow: hidden;
        }

        /* LEFT PANEL - Smaller */
        .left-panel {
            display: flex;
            flex-direction: column;
            gap: 8px;
            animation: slideInLeft 0.8s ease-out;
            height: 100%;
            overflow: hidden;
        }

        .masjid-header {
            background: var(--mm-surface);
            border: 1px solid var(--mm-border);
            border-radius: 16px;
            padding: 10px 14px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            gap: 10px;
            flex-shrink: 0;
        }

        .logo-container {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .logo-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .masjid-info h1 {
            font-size: 1.2em;
            font-weight: 700;
            color: var(--mm-text);
            margin-bottom: 2px;
        }

        .masjid-info p {
            color: var(--mm-muted);
            font-weight: 500;
            font-size: 0.85em;
        }

        .clock-section {
            background: var(--mm-surface);
            border: 1px solid var(--mm-border);
            border-radius: 16px;
            padding: 12px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.06);
            text-align: center;
            flex-shrink: 0;
        }

        .digital-time {
            font-size: 2.2em;
            font-weight: 700;
            color: var(--mm-text);
            margin-bottom: 8px;
        }

        .date-info {
            color: var(--mm-muted);
            font-size: 0.9em;
            font-weight: 500;
            margin-bottom: 6px;
        }

        .hijri-date {
            color: var(--mm-primary);
            font-size: 0.85em;
            font-weight: 600;
        }

        /* SMALLER COUNTDOWN - show title and time on one line on larger screens */
        .countdown-section {
            background: var(--mm-primary);
            color: white;
            border-radius: 8px;
            padding: 8px 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            flex-shrink: 0;
            display: flex;
            flex-direction: row;
            align-items: center;
            justify-content: center; /* center both title and time horizontally */
            gap: 10px;
            text-align: center;
        }

        .countdown-title {
            font-size: 0.9em;
            font-weight: 600;
            margin: 0;
            opacity: 0.95;
            white-space: nowrap;
        }

        .countdown-time {
            font-size: 1.35em; /* slightly larger for emphasis */
            font-weight: 800;
            white-space: nowrap;
            margin: 0;
        }

        /* On small screens stack vertically and center */
        @media (max-width: 480px) {
            .countdown-section { flex-direction: column; align-items: center; }
            .countdown-time { font-size: 1.05em; }
        }

        /* LARGER PRAYER TABLE */
        .prayer-table {
            background: var(--mm-surface);
            border: 1px solid var(--mm-border);
            border-radius: 16px;
            padding: 12px;
            box-shadow: 0 6px 16px rgba(0,0,0,0.06);
            flex: 1;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            flex: 1;
        }

        thead {
            background: #eef5f2;
        }

        thead th {
            padding: 12px 8px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--mm-text);
            font-size: 0.85em;
            text-align: center;
        }

        tbody tr {
            transition: all 0.3s ease;
        }

        tbody td {
            padding: 12px 8px;
            text-align: center;
            background: #fff;
            border-bottom: 1px solid var(--mm-border);
            font-weight: 500;
            font-size: 0.95em;
            vertical-align: middle;
            white-space: nowrap;
        }

        tbody tr:hover {
            background: #f9fcfb;
        }

        tbody tr.current {
            background: linear-gradient(135deg, #fff3cd, #ffeaa7);
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        tbody tr.blink-text {
            color: #134a9c !important;
            font-weight: 1000 !important;
            font-size: 1.1em !important;
            animation: blink 1.3s infinite;
        }

        @keyframes blink {
            0% { opacity: 1; }
            50% { opacity: 0.7; }
            100% { opacity: 1; }
        }

        tbody tr td:first-child {
            font-weight: 700;
            color: var(--mm-primary);
        }

        /* Ensure table is visible */
        .prayer-table {
            min-height: 0;
        }

        /* RIGHT PANEL */
        .right-panel {
            display: flex;
            flex-direction: column;
            animation: slideInRight 0.8s ease-out;
            height: 100%;
            overflow: hidden;
        }

        .messages-container {
            background: var(--mm-surface);
            border: 1px solid var(--mm-border);
            border-radius: 16px;
            padding: 0;
            box-shadow: 0 6px 16px rgba(0,0,0,0.06);
            height: 100%;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .message-item {
            display: none;
            height: 100%;
            flex-direction: column;
            opacity: 0;
            transition: opacity 0.5s ease-in-out;
        }

        .message-item.active {
            display: flex !important;
            opacity: 1 !important;
        }

        .message-header {
            background: var(--mm-primary);
            color: white;
            padding: 20px 25px;
            text-align: center;
            border-radius: 16px 16px 0 0;
            flex-shrink: 0;
        }

        .event-label {
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .event-title {
            font-size: 1.4em;
            font-weight: 700;
            line-height: 1.3;
        }

        .message-content {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 25px;
            background: white;
            border-radius: 0 0 16px 16px;
            overflow: hidden;
        }

        .message-image {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
            object-position: center;
            border-radius: 12px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            transition: transform 0.3s ease;
        }

        .message-image:hover {
            transform: scale(1.02);
        }

        .message-text {
            font-size: 1.2em;
            line-height: 1.6;
            color: var(--mm-text);
            text-align: center;
            font-weight: 500;
        }

        .no-messages {
            height: 100%;
            display: flex !important;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--mm-muted);
            font-size: 1.1em;
            font-weight: 600;
            background: white;
            border-radius: 16px;
        }

        .no-messages i {
            font-size: 2.5em;
            margin-bottom: 20px;
            opacity: 0.6;
            color: var(--mm-primary);
        }

        /* FAB BUTTON */
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: var(--mm-primary);
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(46,125,109,0.3);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .fab:hover {
            background: var(--mm-primary-700);
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(46,125,109,0.4);
        }

        /* ANIMATIONS */
        @keyframes slideInLeft {
            from {
                transform: translateX(-50px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideInRight {
            from {
                transform: translateX(50px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        /* RESPONSIVE */
        @media (max-width: 1200px) {
            .main-container {
                grid-template-columns: 1fr;
                gap: 15px;
                padding: 15px;
                height: auto;
            }
            
            .left-panel {
                height: auto;
            }
            
            .right-panel {
                height: 500px;
            }
        }

        @media (max-width: 768px) {
            .main-container {
                padding: 10px;
                gap: 10px;
            }
            
            .masjid-header {
                flex-direction: column;
                text-align: center;
                gap: 8px;
                padding: 10px 12px;
            }
        }

        /* FLOATING SCREEN STYLES */
        .backdrop {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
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
            transform: translate(-50%, -50%);
            width: 500px;
            max-width: 90vw;
            background: var(--mm-surface);
            border: 1px solid var(--mm-border);
            border-radius: 16px;
            padding: 30px;
            box-shadow: 0 10px 24px rgba(0,0,0,0.06);
            z-index: 1002;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }

        .floating-screen.active {
            opacity: 1;
            visibility: visible;
        }

        .switch-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .switch-title {
            font-size: 1.5em;
            font-weight: 700;
            color: var(--mm-primary);
        }

        .switch-sub {
            color: var(--mm-muted);
            margin-top: 5px;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 24px;
            color: var(--mm-muted);
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .close-btn:hover {
            background: var(--mm-bg);
            color: var(--mm-text);
        }

        .content-container {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .content-card {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 20px;
            border: 2px solid var(--mm-border);
            border-radius: 12px;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
            background: var(--mm-surface);
        }

        .content-card:hover {
            border-color: var(--mm-primary);
            background: var(--mm-bg);
            transform: translateY(-2px);
        }

        .content-card i {
            font-size: 2em;
            color: var(--mm-primary);
        }

        .content-card a {
            margin-left: auto;
            background: var(--mm-primary);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: background 0.3s ease;
        }

        .content-card a:hover {
            background: var(--mm-primary-700);
        }
    </style>
</head>

<body>
    <div class="main-container">
        <!-- LEFT PANEL -->
        <div class="left-panel">
            <!-- Masjid Header -->
            <div class="masjid-header">
                <div class="logo-container">
                    <?php $displayLogo = !empty($logoPath) ? $logoPath : 'assets/default-logo.png'; ?>
                    <img src="<?= htmlspecialchars($displayLogo) ?>" alt="Masjid Logo">
                </div>
                <div class="masjid-info">
                    <h1><?= $masjid ? htmlspecialchars($masjid['masjid_name']) : 'Masjid Not Found' ?></h1>
                    <p><?= $masjid ? htmlspecialchars($masjid['street_address']) : '' ?></p>
                </div>
            </div>

            <!-- Clock Section -->
            <div class="clock-section">
                <div class="digital-time" id="digital-time">00:00:00</div>
                <div class="date-info" id="date-info"></div>
                <div class="hijri-date" id="hijri-date"></div>
            </div>

            <!-- Countdown Section -->
            <div class="countdown-section">
                <div class="countdown-title" id="countdown-title">Next Prayer</div>
                <div class="countdown-time" id="countdown-time">Loading...</div>
            </div>

            <!-- Prayer Table -->
            <div class="prayer-table">
                <table>
                    <thead>
                        <tr>
                            <th>Prayer</th>
                            <th>Azan</th>
                            <th>Jamaat</th>
                        </tr>
                    </thead>
                    <tbody id="prayer-table-body">
                            <?php foreach ($timings as $row): ?>
                                <?php if (strtolower($row['prayer_name']) === 'jumah') continue; // client JS will insert Jumah on Fridays ?>
                                <tr id="<?= strtolower($row['prayer_name']) ?>">
                                    <td><?= htmlspecialchars($row['prayer_name']) ?></td>
                                    <td><?= date('H:i', strtotime($row['azan_time'])) ?></td>
                                    <td><?= date('H:i', strtotime($row['jamaat_time'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RIGHT PANEL -->
        <div class="right-panel">
            <div class="messages-container" id="messages-container">
                <div class="no-messages">
                    <!-- hourglass SVG -->
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                        <path d="M6 2h12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                        <path d="M6 22h12" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
                        <path d="M8 2v6a4 4 0 0 0 2 3.464V12a4 4 0 0 0-2 3.464v6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M16 2v6a4 4 0 0 1-2 3.464V12a4 4 0 0 1 2 3.464v6" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <div>Loading messages...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- FAB Button -->
    <button class="fab" id="switch-screen" aria-label="Switch screen">
        <!-- inline exchange icon SVG (24x24) -->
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
                <!-- close (X) SVG -->
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
                    <path d="M18 6L6 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M6 6l12 12" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </button>
        </div>
        <div class="content-container">
            <div class="content-card">
                <div class="icon">
                    <!-- grid icon -->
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
                    <!-- clock icon -->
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
    // Prayer events array
    const events = <?= json_encode($jamaatEvents) ?>;
    const timings = <?= json_encode($timings) ?>;
    const masjidId = <?= $masjidId ?>;
        
    let messages = [];
    let currentMessageIndex = 0;
    let messageInterval;
    let eventIndex = 0;
    let countdownInterval;
    // Timeout used to wait for the "started" display to finish
    let startedTimeout = null;

        // Digital Clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: false, 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            document.getElementById('digital-time').textContent = timeString;
            
            const dateString = now.toLocaleDateString('en-US', { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            });
            document.getElementById('date-info').textContent = dateString;
        }

        // Countdown Functions (copied from original timing_screen.php)
        // Robust countdown functions (adapted from timescript.js)
        function getEventDate(timeStr) {
            const now = new Date();
            let [h, m, s] = timeStr.split(':').map(Number);
            let eventDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, s);

            // If this event is already past today, schedule for tomorrow
            if (eventDate <= now) {
                eventDate.setDate(eventDate.getDate() + 1);
            }
            return eventDate;
        }

        function getNextEventIndex() {
            const now = new Date();
            for (let i = 0; i < events.length; i++) {
                const [h, m, s] = events[i].time.split(':').map(Number);
                const eventToday = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, s);
                if (eventToday > now) return i;
            }
            return 0;
        }

        function startCountdown() {
            // clear previous timers
            clearInterval(countdownInterval);
            if (startedTimeout) { clearTimeout(startedTimeout); startedTimeout = null; }

            const STARTED_WINDOW_MS = 2 * 60 * 1000; // 2 minutes

            // Defensive: skip past old events or show "has started" for remaining window
            const now = new Date();
            let attempts = 0;
            const maxAttempts = events.length || 1;

            while (attempts < maxAttempts) {
                const [eh, em, es] = events[eventIndex].time.split(':').map(Number);
                const eventTimeToday = new Date(now.getFullYear(), now.getMonth(), now.getDate(), eh, em, es);

                if (eventTimeToday > now) break; // future event

                const elapsed = now - eventTimeToday;
                if (elapsed < STARTED_WINDOW_MS) {
                    // show "has started" for remaining window
                    const remaining = STARTED_WINDOW_MS - elapsed;
                    console.log(events[eventIndex].name + " has started (showing for remaining " + remaining + "ms)");
                    document.getElementById('countdown-title').textContent = events[eventIndex].name;
                    document.getElementById('countdown-time').textContent = events[eventIndex].name + ' has started!';

                    startedTimeout = setTimeout(function() {
                        console.log("Advancing from started event: " + events[eventIndex].name);
                        eventIndex = (eventIndex + 1) % events.length;
                        startCountdown();
                        highlightNextPrayer();
                    }, remaining);

                    return;
                }

                // long past — skip
                console.log("Event " + events[eventIndex].name + " was long ago — skipping to next");
                eventIndex = (eventIndex + 1) % events.length;
                attempts++;
            }

            // start countdown to computed next event (may be tomorrow)
            let eventTime = getEventDate(events[eventIndex].time).getTime();
            console.log("Next event index:", eventIndex, events[eventIndex]);

            countdownInterval = setInterval(() => {
                let nowMs = Date.now();
                let distance = eventTime - nowMs;

                // Time calculations
                let hoursLeft = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                let minutesLeft = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                let secondsLeft = Math.floor((distance % (1000 * 60)) / 1000);

                hoursLeft = Math.max(0, hoursLeft);
                minutesLeft = Math.max(0, minutesLeft);
                secondsLeft = Math.max(0, secondsLeft);

                let timeDisplay = '';
                if (hoursLeft > 0) timeDisplay += hoursLeft + 'h ';
                if (minutesLeft > 0 || hoursLeft > 0) timeDisplay += minutesLeft + 'm ';
                timeDisplay += secondsLeft + 's';

                document.getElementById('countdown-title').textContent = events[eventIndex].name + ' in ';
                document.getElementById('countdown-time').textContent =  timeDisplay;

                if (distance <= 0) {
                    clearInterval(countdownInterval);
                    document.getElementById('countdown-time').textContent = events[eventIndex].name + ' has started!';
                    startedTimeout = setTimeout(function() {
                        eventIndex = (eventIndex + 1) % events.length;
                        startCountdown();
                        highlightNextPrayer();
                    }, STARTED_WINDOW_MS);
                }
            }, 1000);
        }

        // Update prayer table highlighting
        function updatePrayerHighlighting() {
            const now = new Date();
            let currentIndex = -1;
            
            for (let i = 0; i < events.length; i++) {
                let [h, m, s] = events[i].time.split(':');
                let eventTime = new Date();
                eventTime.setHours(h, m, s);
                
                if (eventTime > now) {
                    currentIndex = i - 1;
                    break;
                }
            }
            if (currentIndex < 0) currentIndex = events.length - 1;
            
            const currentPrayer = events[currentIndex].name.split(' ')[0].toLowerCase();
            
            document.querySelectorAll('#prayer-table-body tr').forEach(tr => {
                tr.classList.remove('current');
            });
            
            const currentRow = document.getElementById(currentPrayer);
            if (currentRow) {
                currentRow.classList.add('current');
            }
        }

        // Update the table dynamically on Fridays: remove Jumah row and replace Dhuhr with Jumah data
        function updateTableForFriday() {
            try {
                const isFriday = (new Date()).getDay() === 5; // Friday === 5
                if (!isFriday) return; // nothing to do on other days

                // Find jumah row in timings if present
                const jumahRow = timings.find(r => r.prayer_name && r.prayer_name.toLowerCase() === 'jumah');
                // If no jumahRow, nothing to change
                if (!jumahRow) return;

                // Replace Dhuhr row in the table with Jumah data
                const tbody = document.getElementById('prayer-table-body');
                if (!tbody) return;

                // Update Dhuhr row content
                const dhuhrRow = document.getElementById('dhuhr') || document.getElementById('zuhr') || [...tbody.querySelectorAll('tr')].find(tr => tr.children[0].innerText.toLowerCase().includes('dhuhr') || tr.children[0].innerText.toLowerCase().includes('zuhr'));
                if (dhuhrRow) {
                    dhuhrRow.id = 'jumah';
                    dhuhrRow.children[0].innerText = 'Jumah';
                    dhuhrRow.children[1].innerText = jumahRow.azan_time ? jumahRow.azan_time.slice(0,5) : jumahRow.azan_time;
                    dhuhrRow.children[2].innerText = jumahRow.jamaat_time ? jumahRow.jamaat_time.slice(0,5) : jumahRow.jamaat_time;
                }

                // Remove explicit Jumah rows if any exist in tbody (avoid duplicate)
                [...tbody.querySelectorAll('tr')].forEach(tr => {
                    if (tr.children[0].innerText.toLowerCase().trim() === 'jumah' && tr.id !== 'jumah') {
                        tr.remove();
                    }
                });

                // Update events array: remove any explicit Jumah events and point Dhuhr events to Jumah time
                // First remove explicit Jumah entries
                for (let i = events.length - 1; i >= 0; i--) {
                    if (events[i].name && events[i].name.toLowerCase().startsWith('jumah')) {
                        events.splice(i, 1);
                    }
                }

                // Replace any 'Dhuhr' or 'Zuhr' event times to Jumah's times
                for (let ev of events) {
                    const nameLower = ev.name.toLowerCase();
                    if (nameLower.startsWith('dhuhr') || nameLower.startsWith('zuhr')) {
                        // Determine whether it's Azan or Jamaat
                        if (nameLower.includes('azan')) {
                            ev.time = convertTimeTo24(jumahRow.azan_time || jumahRow.azan_time);
                            ev.name = 'Jumah Azan';
                        } else if (nameLower.includes('jamaat')) {
                            ev.time = convertTimeTo24(jumahRow.jamaat_time || jumahRow.jamaat_time);
                            ev.name = 'Jumah Jamaat';
                        }
                    }
                }

                // Resort events after mutation
                events.sort((a, b) => {
                    const pa = a.time.split(':').map(Number);
                    const pb = b.time.split(':').map(Number);
                    const sa = pa[0]*3600 + pa[1]*60 + (pa[2] || 0);
                    const sb = pb[0]*3600 + pb[1]*60 + (pb[2] || 0);
                    return sa - sb;
                });

            } catch (err) {
                console.error('updateTableForFriday error', err);
            }
        }

        // Helper: ensure time like '13:00' becomes '13:00:00' if needed
        function convertTimeTo24(t) {
            if (!t) return t;
            const parts = t.split(':');
            if (parts.length === 2) return parts[0].padStart(2,'0') + ':' + parts[1].padStart(2,'0') + ':00';
            return t;
        }

        // Message System
        async function fetchMessages() {
            try {
                console.log(`Fetching messages for masjid ID: ${masjidId}`);
                const response = await fetch(`api/get_active_messages.php?masjid_id=${masjidId}`);
                const data = await response.json();
                
                if (data.success && data.messages.length > 0) {
                    messages = data.messages;
                    displayMessages();
                } else {
                    showNoMessages();
                }
            } catch (error) {
                console.error('Error fetching messages:', error);
                showNoMessages();
            }
        }

        function showNoMessages() {
            const container = document.getElementById('messages-container');
            container.innerHTML = `
                <div class="no-messages">
                    <i class="fas fa-info-circle"></i>
                    <div>No active messages</div>
                    <small style="opacity: 0.7; margin-top: 10px;">Create messages in the dashboard</small>
                </div>
            `;
        }

        function displayMessages() {
            const container = document.getElementById('messages-container');
            container.innerHTML = '';
            
            messages.forEach((message, index) => {
                const messageDiv = document.createElement('div');
                messageDiv.className = 'message-item';
                messageDiv.id = `message-${index}`;
                
                if (message.type === 'Image' && message.image_url) {
                    messageDiv.innerHTML = `
                        <div class="message-header">
                            <div class="event-label">Event</div>
                            <div class="event-title">${message.title}</div>
                        </div>
                        <div class="message-content">
                            <img src="${message.image_url}" alt="${message.title}" class="message-image" onload="adjustImageSize(this)">
                        </div>
                    `;
                } else {
                    messageDiv.innerHTML = `
                        <div class="message-header">
                            <div class="event-label">Event</div>
                            <div class="event-title">${message.title}</div>
                        </div>
                        <div class="message-content">
                            <div class="message-text">${message.content || 'No content available'}</div>
                        </div>
                    `;
                }
                
                container.appendChild(messageDiv);
            });
            
            startMessageRotation();
        }

        function showMessage(index) {
            const allMessages = document.querySelectorAll('.message-item');
            allMessages.forEach(item => {
                item.classList.remove('active');
            });
            
            const messageElement = document.getElementById(`message-${index}`);
            if (messageElement) {
                messageElement.classList.add('active');
            }
        }

        function startMessageRotation() {
            if (messageInterval) clearTimeout(messageInterval);
            
            currentMessageIndex = 0;
            showMessage(currentMessageIndex);
            
            if (messages.length > 1) {
                scheduleNextMessage();
            }
        }

        function scheduleNextMessage() {
            if (messages.length <= 1) return;
            
            const currentMessage = messages[currentMessageIndex];
            const duration = Math.max(3, currentMessage?.duration || 10) * 1000;
            
            messageInterval = setTimeout(() => {
                currentMessageIndex = (currentMessageIndex + 1) % messages.length;
                showMessage(currentMessageIndex);
                scheduleNextMessage();
            }, duration);
        }

        // Dynamic image sizing
        function adjustImageSize(img) {
            if (!img.complete || !img.naturalWidth) return;
            
            const container = img.closest('.message-content');
            if (!container) return;
            
            const containerWidth = container.clientWidth - 80;
            const containerHeight = container.clientHeight - 80;
            const aspectRatio = img.naturalWidth / img.naturalHeight;
            
            let targetWidth, targetHeight;
            
            if (aspectRatio > (containerWidth / containerHeight)) {
                targetWidth = Math.min(containerWidth, img.naturalWidth);
                targetHeight = targetWidth / aspectRatio;
                
                if (targetHeight > containerHeight) {
                    targetHeight = containerHeight;
                    targetWidth = targetHeight * aspectRatio;
                }
            } else {
                targetHeight = Math.min(containerHeight, img.naturalHeight);
                targetWidth = targetHeight * aspectRatio;
                
                if (targetWidth > containerWidth) {
                    targetWidth = containerWidth;
                    targetHeight = targetWidth / aspectRatio;
                }
            }
            
            img.style.width = targetWidth + 'px';
            img.style.height = targetHeight + 'px';
        }

        // Hijri Date
        const hijriMonths = {
            "Muharram": "Muharram", "Šafar": "Safar", "Rabīʿ al-awwal": "Rabi al-Awwal",
            "Rabīʿ al-thānī": "Rabi al-Akhir", "Jumādā al-ūlá": "Jumadi al-Awwal",
            "Jumādā al-ākhirah": "Jumadi al-Akhir", "Rajab": "Rajab", "Shaʿbān": "Sha'ban",
            "Ramaḍān": "Ramazan", "Shawwāl": "Shawwal", "Dhū al-Qaʿdah": "Zhul-Qi'dah",
            "Dhū al-Ḥijjah": "Zhul-Hijjah"
        };

        function updateHijriDate() {
            if (!events[3]) return;
            
            const now = new Date();
            const [h, m, s] = events[3].time.split(':').map(Number);
            let maghrib = new Date();
            maghrib.setHours(h, m, s, 0);
            
            const hijriDateFor = now.getTime() >= maghrib.getTime() 
                ? new Date(now.getTime() + 24 * 60 * 60 * 1000) 
                : now;
                
            const day = String(hijriDateFor.getDate()).padStart(2, '0');
            const month = String(hijriDateFor.getMonth() + 1).padStart(2, '0');
            const year = hijriDateFor.getFullYear();
            
            fetch(`https://api.aladhan.com/v1/gToH?date=${day}-${month}-${year}`)
                .then(res => res.json())
                .then(data => {
                    const monthHijri = hijriMonths[data.data.hijri.month.en];
                    document.getElementById('hijri-date').textContent = 
                        `${data.data.hijri.day} ${monthHijri} ${data.data.hijri.year}`;
                })
                .catch(() => {
                    document.getElementById('hijri-date').textContent = 'Hijri Date';
                });
        }

        // FAB Controls (same behavior as timing_screen.php)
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

        // Initialize application
        
        // Initialize everything
        updateClock();
        setInterval(updateClock, 1000);

        // Defensive: only initialize countdown/highlighting if events exist
        if (Array.isArray(events) && events.length > 0) {
            // If today is not Friday, remove any Jumah events and ensure Dhuhr exists
            const isFriday = (new Date()).getDay() === 5;
            if (!isFriday) {
                // remove Jumah entries in-place
                for (let i = events.length - 1; i >= 0; i--) {
                    if (events[i] && events[i].name && events[i].name.toLowerCase().trim().includes('jumah')) {
                        events.splice(i, 1);
                    }
                }

                // Ensure Dhuhr entries exist; if missing, restore from timings
                const hasDhuhr = events.some(e => {
                    const n = (e && e.name) ? e.name.toLowerCase() : '';
                    return n.startsWith('dhuhr') || n.startsWith('zuhr');
                });
                if (!hasDhuhr && Array.isArray(timings)) {
                    const dhuhrTiming = timings.find(t => t.prayer_name && (t.prayer_name.toLowerCase().trim().includes('dhuhr') || t.prayer_name.toLowerCase().trim().includes('zuhr')));
                    if (dhuhrTiming) {
                        const normalizeTime = (t) => {
                            if (!t) return null;
                            const parts = t.split(':').map(Number);
                            if (parts.length === 2) return String(parts[0]).padStart(2,'0') + ':' + String(parts[1]).padStart(2,'0') + ':00';
                            if (parts.length >= 3) return String(parts[0]).padStart(2,'0') + ':' + String(parts[1]).padStart(2,'0') + ':' + String(parts[2]).padStart(2,'0');
                            return t;
                        };
                        const az = normalizeTime(dhuhrTiming.azan_time);
                        const ja = normalizeTime(dhuhrTiming.jamaat_time);
                        if (az) events.push({ name: 'Dhuhr Azan', time: az });
                        if (ja) events.push({ name: 'Dhuhr Jamaat', time: ja });
                    }
                }
            }

            // Apply Friday adjustments first (may mutate events and table)
            try { updateTableForFriday(); } catch(e) { console.error(e); }

            // client-side sort (HH:MM:SS)
            events.sort((a, b) => {
                const pa = a.time.split(':').map(Number);
                const pb = b.time.split(':').map(Number);
                const sa = pa[0]*3600 + pa[1]*60 + (pa[2] || 0);
                const sb = pb[0]*3600 + pb[1]*60 + (pb[2] || 0);
                return sa - sb;
            });

            // Initialize countdown and table highlighting
            eventIndex = getNextEventIndex();
            startCountdown();
            updatePrayerHighlighting();
            setInterval(updatePrayerHighlighting, 60000);
        }
        
        // Add table blinking for next prayer (exactly like original timing_screen)
        function highlightNextPrayer() {
            const nextNamaz = events[eventIndex].name.split(" ")[0].toLowerCase();
            console.log("Next Namaz from events:", nextNamaz);
            const namazs = document.querySelector("#prayer-table-body");
            const namazRows = namazs.querySelectorAll("tr");
            
            // Reset all rows
            namazRows.forEach(row => {
                row.classList.remove('blink-text');
                row.style.color = '';
                row.style.fontWeight = '';
                row.style.fontSize = '';
            });
            
            // Highlight next prayer
            namazRows.forEach(namaz => {
                const namazName = namaz.children[0];
                if (namazName.innerText.toLowerCase() === nextNamaz) {
                    namaz.classList.add('blink-text');
                }
            });
        }
        
        // Call highlighting after countdown is initialized
        setTimeout(highlightNextPrayer, 100);
        
        updateHijriDate();
        setInterval(updateHijriDate, 60 * 60 * 1000);
        
        fetchMessages();
        setInterval(fetchMessages, 5 * 60 * 1000);

        // Window resize handler
        window.addEventListener('resize', () => {
            const activeMessage = document.querySelector('.message-item.active img');
            if (activeMessage) {
                setTimeout(() => adjustImageSize(activeMessage), 100);
            }
        });
    </script>
</body>
</html>