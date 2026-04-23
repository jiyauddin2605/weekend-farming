// Weekend Farming - Main JavaScript

document.addEventListener('DOMContentLoaded', function() {

    // Auto-hide alerts
    const alerts = document.querySelectorAll('.auto-dismiss');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'all 0.5s';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // Animate elements on scroll
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('animate-fadeup');
                entry.target.style.opacity = '1';
            }
        });
    }, { threshold: 0.15 });

    document.querySelectorAll('.scroll-animate').forEach(el => {
        el.style.opacity = '0';
        observer.observe(el);
    });

    // Counter animation for hero stats
    function animateCounter(el) {
        const target = parseInt(el.getAttribute('data-target'));
        const duration = 2000;
        const step = target / (duration / 16);
        let current = 0;
        const timer = setInterval(() => {
            current += step;
            if (current >= target) {
                current = target;
                clearInterval(timer);
            }
            el.textContent = Math.floor(current) + (el.getAttribute('data-suffix') || '');
        }, 16);
    }

    const counters = document.querySelectorAll('[data-target]');
    if (counters.length) {
        const cObserver = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    cObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        counters.forEach(c => cObserver.observe(c));
    }

    // Preview image on file input change
    const imgInputs = document.querySelectorAll('.img-preview-input');
    imgInputs.forEach(input => {
        input.addEventListener('change', function() {
            const previewId = this.getAttribute('data-preview');
            const preview = document.getElementById(previewId);
            if (preview && this.files[0]) {
                const reader = new FileReader();
                reader.onload = e => preview.src = e.target.result;
                reader.readAsDataURL(this.files[0]);
            }
        });
    });

    // Star rating interaction
    const starLabels = document.querySelectorAll('.star-rating label');
    starLabels.forEach((label, i) => {
        label.addEventListener('mouseover', function() {
            const allLabels = this.closest('.star-rating').querySelectorAll('label');
            allLabels.forEach((l, j) => {
                l.style.color = j <= i ? '#fbbf24' : '#ddd';
            });
        });

        label.addEventListener('mouseleave', function() {
            const allLabels = this.closest('.star-rating').querySelectorAll('label');
            const checked = this.closest('.star-rating').querySelector('input:checked');
            if (checked) {
                const checkedIndex = Array.from(allLabels).indexOf(checked.nextElementSibling);
                allLabels.forEach((l, j) => {
                    l.style.color = j <= checkedIndex ? '#fbbf24' : '#ddd';
                });
            } else {
                allLabels.forEach(l => l.style.color = '#ddd');
            }
        });
    });

    // Booking form: update total price
    const peopleInput = document.getElementById('number_of_people');
    const pricePerPerson = document.getElementById('price_per_person');
    const totalDisplay = document.getElementById('total_price');

    if (peopleInput && pricePerPerson && totalDisplay) {
        function updateTotal() {
            const people = parseInt(peopleInput.value) || 1;
            const price = parseFloat(pricePerPerson.value) || 0;
            totalDisplay.textContent = '₹' + (people * price).toFixed(2);
        }
        peopleInput.addEventListener('input', updateTotal);
        updateTotal();
    }
});

// Initialize Google Maps for travel directions
function initTravelMap(originLat, originLng, destLat, destLng) {
    const origin = { lat: parseFloat(originLat), lng: parseFloat(originLng) };
    const destination = { lat: parseFloat(destLat), lng: parseFloat(destLng) };

    const map = new google.maps.Map(document.getElementById('map'), {
        zoom: 10,
        center: origin,
        styles: [
            { featureType: 'poi.business', stylers: [{ visibility: 'simplified' }] },
            { elementType: 'geometry', stylers: [{ color: '#f5f5f5' }] }
        ]
    });

    const directionsService = new google.maps.DirectionsService();
    const directionsRenderer = new google.maps.DirectionsRenderer({
        polylineOptions: { strokeColor: '#2d8f48', strokeWeight: 5 }
    });

    directionsRenderer.setMap(map);

    directionsService.route({
        origin: origin,
        destination: destination,
        travelMode: google.maps.TravelMode.DRIVING
    }, function(result, status) {
        if (status === 'OK') {
            directionsRenderer.setDirections(result);
            const leg = result.routes[0].legs[0];
            document.getElementById('travel-distance').textContent = leg.distance.text;
            document.getElementById('travel-duration').textContent = leg.duration.text;
        }
    });
}

// Get user's current location
function getUserLocation(callback) {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            pos => callback(pos.coords.latitude, pos.coords.longitude),
            () => alert('Location access denied. Please allow location access for directions.')
        );
    } else {
        alert('Geolocation is not supported by your browser.');
    }
}
