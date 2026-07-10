import './bootstrap';

// Registers window.mapCanvas before Livewire starts Alpine and scans the
// DOM for x-data="mapCanvas(...)" (Wave 0 spec §7).
import './map/map-canvas';
