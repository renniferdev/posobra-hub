import Chart from 'chart.js/auto';

// Padrões visuais de todos os gráficos
Chart.defaults.font.family = "Inter, ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;

/**
 * Cria (ou recria) um gráfico dentro de um <canvas>.
 * A configuração vem pronta do PHP (ver resources/views/livewire/painel.blade.php).
 */
window.criarGrafico = (canvas, config) => {
    if (canvas._grafico) {
        canvas._grafico.destroy(); // evita gráfico duplicado quando a página é trocada com wire:navigate
    }
    canvas._grafico = new Chart(canvas, config);
};
