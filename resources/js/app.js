import './bootstrap';
import Chart from 'chart.js/auto'; // Import Chart.js
window.Chart = Chart; // Make Chart.js globally accessible
Chart.defaults.font.family = "'Figtree', 'Pyidaungsu', 'Padauk', 'Myanmar Text', sans-serif"; // Myanmar text in charts
import Swal from 'sweetalert2'; // Import SweetAlert2
window.Swal = Swal; // Make SweetAlert2 globally accessible

import JsBarcode from 'jsbarcode'; // Barcode stickers
window.JsBarcode = JsBarcode;
