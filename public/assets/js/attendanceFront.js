function displayclock() {
    var clockEl = document.getElementById('clock');
    if (!clockEl) return;

    var now = new Date();
    var hrs = now.getHours();
    var min = now.getMinutes();
    var sec = now.getSeconds();
    var period = hrs >= 12 ? 'PM' : 'AM';

    hrs = hrs % 12;
    if (hrs === 0) hrs = 12;

    clockEl.textContent =
        String(hrs).padStart(2, '0') + ':' +
        String(min).padStart(2, '0') + ':' +
        String(sec).padStart(2, '0') + ' ' + period;

    var dateEl = document.getElementById('clock-date');
    if (dateEl) {
        dateEl.textContent = now.toLocaleDateString(undefined, {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
}

displayclock();
setInterval(displayclock, 1000);

