import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

const css = getComputedStyle(document.documentElement);
const token = (name, fallback) => css.getPropertyValue(name).trim() || fallback;

window.harvestaChartColors = {
    forest: token('--color-forest', '#173F35'),
    gold: token('--color-gold', '#D6A84B'),
    forestSoft: token('--color-forest-soft', '#E4ECE7'),
    goldSoft: token('--color-gold-soft', '#F7EBCF'),
    muted: token('--color-muted', '#5F6862'),
    white: token('--color-white', '#FFFFFF'),
};

Chart.defaults.font.family = "'Figtree Variable', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = token('--color-muted', '#5F6862');
Chart.defaults.borderColor = token('--color-line', '#E2DDCF');

Alpine.start();
