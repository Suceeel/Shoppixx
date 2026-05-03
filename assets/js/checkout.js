// Area options for each city
const areaOptions = {
    'Kathmandu': [
        'Baneshwor', 'Balaju', 'Budhanilkantha', 'Chabahil', 'Kalimati',
        'Kirtipur', 'Koteshwor', 'New Road', 'Putalisadak', 'Swayambhu'
    ],
    'Lalitpur': [
        'Jawalakhel', 'Kupondole', 'Lagankhel', 'Mahalaxmi', 'Mangalbazar',
        'Patan', 'Pulchowk', 'Satdobato', 'Sanepa', 'Thaiba'
    ],
    'Bhaktapur': [
        'Balkot', 'Dadhikot', 'Jagati', 'Katunje', 'Kaushaltar',
        'Lokanthali', 'Madhyapur Thimi', 'Nagarkot', 'Suryabinayak', 'Tathali'
    ]
};

// Update area options when city is selected
document.getElementById('city').addEventListener('change', function() {
    const citySelect = this;
    const areaSelect = document.getElementById('area');
    const areas = areaOptions[citySelect.value] || [];
    
    // Clear existing options
    areaSelect.innerHTML = '<option value="">Select Area</option>';
    
    // Add new options
    areas.forEach(area => {
        const option = document.createElement('option');
        option.value = area;
        option.textContent = area;
        areaSelect.appendChild(option);
    });
});

// Set minimum date to today and maximum date to 7 days from today
document.addEventListener('DOMContentLoaded', function() {
    const dateInput = document.getElementById('delivery_date');
    const today = new Date();
    const maxDate = new Date();
    maxDate.setDate(today.getDate() + 7);
    
    // Format dates as YYYY-MM-DD
    dateInput.min = today.toISOString().split('T')[0];
    dateInput.max = maxDate.toISOString().split('T')[0];
    
    // Set default value to tomorrow
    const tomorrow = new Date();
    tomorrow.setDate(today.getDate() + 1);
    dateInput.value = tomorrow.toISOString().split('T')[0];
}); 