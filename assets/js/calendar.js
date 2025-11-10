// Calendar Functionality

function initCalendar() {
    const calendarEl = document.getElementById('calendar');
    
    if (calendarEl) {
        const calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'dayGridMonth',
            events: '/api/events_feed.php',
            eventClick: function(info) {
                showEventDetail(info.event.id);
            }
        });
        
        calendar.render();
    }
}

function showEventDetail(eventId) {
    fetch(`/api/event_detail.php?id=${eventId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Display event details
                console.log('Event:', data.data);
            }
        })
        .catch(error => console.error('Error:', error));
}

document.addEventListener('DOMContentLoaded', initCalendar);
