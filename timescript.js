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

    function updateTableForFriday() {
        let today = new Date().getDay();
        if (today === 5) { // Friday
            events[2] = { name: "Jumah Azan", time: "13:00:00" };
            events[3] = { name: "Jumah Jamaat", time: "14:00:00" };
    
            document.querySelector("tbody").innerHTML = `
                <tr>
                    <td>Fajr</td>
                    <td>4:45</td>
                    <td>5:15</td>
                </tr>
                <tr>
                    <td>Jumah</td>
                    <td>1:00</td>
                    <td>2:00</td>
                </tr>
                <tr>
                    <td>Asr</td>
                    <td>5:30</td>
                    <td>6:10</td>
                </tr>
                <tr>
                    <td>Maghrib</td>
                    <td>7:00</td>
                    <td>7:03</td>
                </tr>
                <tr>
                    <td>Isha</td>
                    <td>8:20</td>
                    <td>8:40</td>
                </tr>
                <tr>
                    <td>Shurooq</td>
                    <td>6:05</td>
                    <td>-</td>
                </tr>
            `;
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
        eventDate.setDate(eventDate.getDate());
    }

    return eventDate;
}

let eventTime = getEventDate(events[eventIndex].time);



    function getNextEventIndex() {
        let now = new Date();
        for (let i = 0; i < events.length; i++) {
            let eventTime = getEventDate(events[i].time);
            // console.log("Now:", now);
            // console.log("Checking event:", eventTime);
            console.log(i)
            console.log("Event:", events[i].name, eventTime, "Now:", now);      
            if (eventTime > now) {
                return i;
            }
        }
        return 0; // If all events are past, start with the first event
    }

    function startCountdown() {
        clearInterval(countdownInterval);

    let eventTime = getEventDate(events[eventIndex].time);

    countdownInterval = setInterval(function() {
        let now = new Date().getTime();
        let distance = eventTime - now;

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

        // If the countdown is finished, switch to the next event
        if (distance < 0) {
            clearInterval(countdownInterval);
            document.getElementById("countdown-timer").innerHTML = events[eventIndex].name + " has started!";
            setTimeout(function() {
                eventIndex = (eventIndex + 1) % events.length;
                startCountdown();
            }, 5000); // Display the "started" message for 5 seconds
        }
    }, 1000);
}

// Start the first countdown

updateTableForFriday();
eventIndex = getNextEventIndex();
console.log("Next event index:", eventIndex, events[eventIndex]);
startCountdown();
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

