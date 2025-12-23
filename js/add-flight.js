/**
 * Add Flight JavaScript
 * Handles dynamic form fields for flight creation
 */

let timeCounter = 0;

function addTimeInput() {
    const container = document.getElementById('flightTimes');
    const div = document.createElement('div');
    div.className = 'time-input-group';
    div.innerHTML = `
        <div class="time-input-header">
            <h4>City ${timeCounter + 1} Schedule</h4>
            <button type="button" class="btn-remove" onclick="this.parentElement.parentElement.remove()">Remove</button>
        </div>
        <div class="time-input-fields">
            <div class="form-group-inline">
                <label>City Name:</label>
                <input type="text" name="cities[]" placeholder="e.g., New York" required>
            </div>
            <div class="form-group-inline">
                <label>Arrival Date & Time:</label>
                <input type="date" name="start_dates[]" required>
                <input type="time" name="start_times[]" required>
            </div>
            <div class="form-group-inline">
                <label>Departure Date & Time:</label>
                <input type="date" name="end_dates[]" required>
                <input type="time" name="end_times[]" required>
            </div>
        </div>
    `;
    container.appendChild(div);
    timeCounter++;
}

$(document).ready(function() {
    $('#addTimeBtn').on('click', addTimeInput);
    
    // Add first time input by default
    addTimeInput();
});

