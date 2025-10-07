// Function to update clock and date
function updateClock() {
    let now = new Date();
    let hours = now.getHours();
    let minutes = now.getMinutes();
    let seconds = now.getSeconds();

    // Pad single digit minutes and seconds with a leading zero
    minutes = minutes < 10 ? '0' + minutes : minutes;
    seconds = seconds < 10 ? '0' + seconds : seconds;

    let timeString = hours + ':' + minutes;

    document.getElementById('time').textContent = timeString;

    let dateString = now.toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });

    document.getElementById('date').innerHTML = dateString;
}

// Update the clock every second
setInterval(updateClock, 1000);

// let events = [
//     0: { name: "Fajr Azan", time: "4:45:00" },
//     1: { name: "Fajr Jamaat", time: "5:15:00" },
//     2: { name: "Zuhr Azan", time: "13:00:00" },
//     3: { name: "Zuhr Jamaat", time: "13:30:00" },
//     4: { name: "Asr Azan", time: "17:30:00" },
//     5: { name: "Asr Jamaat", time: "18:10:00" },
//     6: { name: "Maghrib Azan", time: "19:00:00" },
//     7: { name: "Maghrib Jamaat", time: "19:03:00" },
//     8: { name: "Isha Azan", time: "20:20:00" },
//     9: { name: "Isha Jamaat", time: "20:40:00" }
// ];

console.log(events)
let eventIndex = 2;
let countdownInterval;
// Timeout used to wait for the "started" display to finish
let startedTimeout = null;

// Defensive guard: ensure `events` is defined and is a non-empty array before proceeding
if (!Array.isArray(events) || events.length === 0) {
    console.error('timescript.js: `events` is not defined or empty. Countdown will not start.', events);
} else {
    // All initialization that depends on `events` goes inside this block
    // Ensure events are sorted client-side as well (HH:MM:SS)
    // If today is not Friday, remove any Jumah entries that might exist in the events array
    const isFriday = (new Date()).getDay() === 5;
    // helper: normalize prayer names (lowercase, remove punctuation and diacritics)
    function normalizeName(s) {
        if (!s) return '';
        // remove diacritics and non-letters, collapse spaces
        return s.toString().toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '').replace(/[^a-z0-9\s]/g, '').trim();
    }
    function isDhuhrName(s) {
        const n = normalizeName(s);
        return n.includes('dhuhr') || n.includes('zuhr') || n.includes('zuh') || n.includes('dhu');
    }
    function isJumahName(s) {
        const n = normalizeName(s);
        return n.includes('jumah') || n.includes('jumuah') || n.includes('jummah') || n.includes('juma');
    }
    if (!isFriday) {
        // Remove 'Jumah' entries in-place to avoid reassigning the `events` const
        for (let i = events.length - 1; i >= 0; i--) {
            if (events[i] && events[i].name && isJumahName(events[i].name)) {
                events.splice(i, 1);
            }
        }

        // If Dhuhr entries are missing, try to reinstate them from the `timings` payload
        const hasDhuhr = events.some(e => {
            const n = (e && e.name) ? e.name.toLowerCase() : '';
            return n.startsWith('dhuhr') || n.startsWith('zuhr');
        });
        if (!hasDhuhr && Array.isArray(timings)) {
                const dhuhrTiming = timings.find(t => t.prayer_name && isDhuhrName(t.prayer_name));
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

    events.sort((a, b) => {
        const pa = a.time.split(':').map(Number);
        const pb = b.time.split(':').map(Number);
        const sa = pa[0]*3600 + pa[1]*60 + (pa[2] || 0);
        const sb = pb[0]*3600 + pb[1]*60 + (pb[2] || 0);
        return sa - sb;
    });

    // Start the first countdown and initialize labels/highlighting
    updateTableForFriday();
    eventIndex = getNextEventIndex();
    console.log("Next event index:", eventIndex, events[eventIndex]);
    startCountdown();

    // Prayer label updater
    // Run every minute
    setInterval(updatePrayerLabels, 60000);
    updatePrayerLabels();

    // highlightting the salah times in the table
    nextNamaz = events[eventIndex].name.split(" ")[0].toLowerCase();
    console.log("Next Namaz from events:", nextNamaz);
    namazs  = document.querySelector("tbody");
    namazs = namazs.querySelectorAll("tr");
    namazs.forEach(namaz => {
        namazName = namaz.children[0]
        if(namazName.innerText.toLowerCase() === nextNamaz) {
            namaz.style.color = "#134a9cff";
            namaz.style.fontWeight = 1000;
            namaz.style.fontSize = "1.2em";
            namaz.classList.add("blink-text");
        }
    })

}

    function updateTableForFriday() {
        // Use timings array provided by PHP to dynamically update the table for Friday
        let today = new Date().getDay();
        if (today === 5 && Array.isArray(timings) && timings.length > 0) { // Friday
            // Find index of Dhuhr in the rendered table (we assume prayer order matches timings)
            const tbody = document.querySelector('tbody');
            if (!tbody) return;

            // Build new tbody HTML by mapping timings; replace Dhuhr with Jumah label
            // Find primary timings
            const dhuhrTiming = timings.find(t => t.prayer_name.toLowerCase() === 'dhuhr');
            const jumahTiming = timings.find(t => t.prayer_name.toLowerCase() === 'jumah');
            const replacementTiming = jumahTiming || dhuhrTiming;

            let rowsHtml = '';
            for (let i = 0; i < timings.length; i++) {
                const row = timings[i];
                const pname = row.prayer_name.toLowerCase();

                // Skip any explicit Jumah rows to avoid duplicates; we'll use Dhuhr's row as Jumah
                if (pname === 'jumah') continue;

                let label = row.prayer_name;
                let azan = row.azan_time;
                let jamaat = row.jamaat_time;

                if (pname === 'dhuhr') {
                    // Replace Dhuhr with Jumah label and use replacementTiming data if available
                    label = 'Jumah';
                    if (replacementTiming) {
                        azan = replacementTiming.azan_time;
                        jamaat = replacementTiming.jamaat_time;
                    }
                }

                // Format times for display H:MM
                const az = azan ? azan.split(':').map(Number) : [0,0];
                const ja = jamaat ? jamaat.split(':').map(Number) : [0,0];
                const azanDisplay = azan ? `${az[0]}:${String(az[1]).padStart(2,'0')}` : '-';
                const jamaatDisplay = jamaat ? `${ja[0]}:${String(ja[1]).padStart(2,'0')}` : '-';

                rowsHtml += `<tr><td>${label}</td><td>${azanDisplay}</td><td>${jamaatDisplay}</td></tr>`;
            }

            tbody.innerHTML = rowsHtml;

            // Update events array: remove any existing Jumah entries and repoint Dhuhr entries to Jumah
            // Remove existing 'Jumah' entries
            for (let i = events.length - 1; i >= 0; i--) {
                if (events[i].name.toLowerCase().startsWith('jumah')) events.splice(i, 1);
            }

            // Repoint Dhuhr entries to Jumah using replacementTiming
            if (replacementTiming) {
                for (let i = 0; i < events.length; i++) {
                    if (events[i].name.toLowerCase().startsWith('dhuhr')) {
                        if (events[i].name.toLowerCase().includes('azan')) {
                            events[i].name = 'Jumah Azan';
                            events[i].time = replacementTiming.azan_time;
                        } else {
                            events[i].name = 'Jumah Jamaat';
                            events[i].time = replacementTiming.jamaat_time;
                        }
                    }
                }
            }
        }
    }

//     function getEventDate(timeStr) {
//     const now = new Date();
//     let [h, m, s] = timeStr.split(':').map(Number);
//     return new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, s);
// }

function getEventDate(timeStr) {
    const now = new Date();
    let [h, m, s] = timeStr.split(':').map(Number);

    let eventDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, s);

    // If this event is already past today, schedule for tomorrow
    if (eventDate <= now) {
        // schedule for tomorrow
        eventDate.setDate(eventDate.getDate() + 1);
    }

    return eventDate;
}


    // Find the next upcoming event index based on today's times
    function getNextEventIndex() {
        const now = new Date();
        for (let i = 0; i < events.length; i++) {
            const [h, m, s] = events[i].time.split(':').map(Number);
            const eventToday = new Date(now.getFullYear(), now.getMonth(), now.getDate(), h, m, s);
            console.log(i);
            console.log("Event:", events[i].name, eventToday, "Now:", now);
            if (eventToday > now) return i;
        }
        // If none later today, start with the first event (tomorrow)
        return 0;
    }



    

    // Timeout used to wait for the "started" display to finish (declared earlier)

    function startCountdown() {
        // Defensive: clear previous timers
        clearInterval(countdownInterval);
        if (startedTimeout) { clearTimeout(startedTimeout); startedTimeout = null; }

        const STARTED_WINDOW_MS = 2 * 60 * 1000; // 2 minutes

        // Use a bounded loop to skip past events that are long finished and to handle events
        // that started within the STARTED_WINDOW_MS. This avoids recursive re-entry and
        // prevents an accidental infinite loop when times/data are inconsistent.
        const now = new Date();
        let attempts = 0;
        const maxAttempts = events.length || 1;

        while (attempts < maxAttempts) {
            const [eh, em, es] = events[eventIndex].time.split(':').map(Number);
            const eventTimeToday = new Date(now.getFullYear(), now.getMonth(), now.getDate(), eh, em, es);

            if (eventTimeToday > now) {
                // This event is still in the future today — break and start countdown to it
                break;
            }

            const elapsed = now - eventTimeToday;
            if (elapsed < STARTED_WINDOW_MS) {
                // Event started recently — show "has started" for remaining window then advance
                const remaining = STARTED_WINDOW_MS - elapsed;
                console.log(events[eventIndex].name + " has started (showing for remaining " + remaining + "ms)");
                document.getElementById("countdown-timer").innerHTML = events[eventIndex].name + " has started!";

                // Schedule move to next event after the remaining started window
                startedTimeout = setTimeout(function() {
                    console.log("Advancing from started event: " + events[eventIndex].name);
                    eventIndex = (eventIndex + 1) % events.length;
                    startCountdown();
                }, remaining);

                return;
            }

            // Event is long past — skip to next and continue loop
            console.log("Event " + events[eventIndex].name + " was long ago — skipping to next");
            eventIndex = (eventIndex + 1) % events.length;
            attempts++;
            // If we've looped through all events and none are in future or within started window,
            // we'll fall through and start a countdown to the computed event (which will be scheduled for tomorrow).
        }

        // Compute next target time (may be tomorrow if all today's times passed)
        let eventTime = getEventDate(events[eventIndex].time).getTime();

        countdownInterval = setInterval(function() {
            let nowMs = Date.now();
            let distance = eventTime - nowMs;

            // Time calculations for hours, minutes, and seconds
            let hoursLeft = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            let minutesLeft = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            let secondsLeft = Math.floor((distance % (1000 * 60)) / 1000);

            // Display the result in the element with id="countdown-timer"
            let countdownDisplay = events[eventIndex].name + " in ";
            let time='';
            if (hoursLeft > 0) time += hoursLeft + "h ";
            if (minutesLeft > 0 || hoursLeft > 0) time += minutesLeft + "min ";
            time += secondsLeft + "s ";
            countdownDisplay += `<br><h1 style="font-size: 3em; font-weight: 900;">${time}</h1>`;
            document.getElementById("countdown-timer").innerHTML = countdownDisplay;

            // When countdown reaches the event time, show "has started" for STARTED_WINDOW_MS then advance
            if (distance <= 0) {
                clearInterval(countdownInterval);
                document.getElementById("countdown-timer").innerHTML = events[eventIndex].name + " has started!";
                startedTimeout = setTimeout(function() {
                    eventIndex = (eventIndex + 1) % events.length;
                    startCountdown();
                }, STARTED_WINDOW_MS);
            }
        }, 1000);
    }

function updatePrayerLabels() {
    let now = new Date();
    let currentIndex = -1;

    for (let i = 0; i < events.length; i++) {
        let [h, m, s] = events[i].time.split(":");
        let eventTime = new Date();
        eventTime.setHours(h, m, s);

        if (eventTime > now) {
            currentIndex = i - 1;
            break;
        }
    }
    if (currentIndex < 0) currentIndex = events.length - 1;

    let currentPrayer = events[currentIndex].name.split(" ")[0].toLowerCase();
    let nextPrayer = events[(currentIndex + 1) % events.length].name.split(" ")[0].toLowerCase();
    let previousPrayer = events[(currentIndex - 1 + events.length) % events.length].name.split(" ")[0].toLowerCase();

    // Reset all
    document.querySelectorAll(".prayer").forEach(el => el.className = "prayer");
    // Highlight 3 layers
    if (document.getElementById(currentPrayer)) document.getElementById(currentPrayer).classList.add("current");
    if (document.getElementById(nextPrayer)) document.getElementById(nextPrayer).classList.add("next");
    if (document.getElementById(previousPrayer)) document.getElementById(previousPrayer).classList.add("previous");
}

btn = document.getElementById('nightMode');

nightMode = document.querySelector('body')

let flag = 0
btn.addEventListener('click',()=>{
    console.log("clicked", flag)
    if(flag==0){
        nightMode.style.backgroundColor = "black";
        flag = 1
    }else{
        nightMode.style.backgroundColor = "white";
        flag = 0
    }
})
