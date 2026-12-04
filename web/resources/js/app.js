import Chart from 'chart.js/auto';

// Padrões visuais de todos os gráficos
Chart.defaults.font.family = "Inter, ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;

/**
 * Cria (ou recria) um gráfico dentro de um <canvas>.
 * A configuração vem pronta do PHP (ver resources/views/livewire/painel.blade.php).
 */
window.criarGrafico = (canvas, { urls, ...config }) => {
    if (canvas._grafico) {
        canvas._grafico.destroy(); // evita gráfico duplicado quando a página é trocada com wire:navigate
    }

    // "urls" (opcional): uma URL por barra/fatia. Clicar abre a lista de Chamados já filtrada (o PHP monta o endereço).
    if (urls) {
        config.options = config.options || {};
        config.options.onClick = (_evento, elementos) => {
            const url = elementos.length ? urls[elementos[0].index] : null;
            if (!url) return;
            window.Livewire ? window.Livewire.navigate(url) : (window.location.href = url);
        };
        config.options.onHover = (evento, elementos) => {
            evento.native.target.style.cursor = elementos.length ? 'pointer' : 'default';
        };
    }

    canvas._grafico = new Chart(canvas, config);
};

/**
 * Máscaras de digitação dos formulários de cadastro (só visual: o servidor limpa e valida de novo).
 * Uso no Blade: x-on:input="$el.value = mascara('cpf', $el.value)"
 */
window.mascara = (tipo, valor) => {
    const d = String(valor).replace(/\D/g, '');

    if (tipo === 'cpf') {
        return d.slice(0, 11)
            .replace(/^(\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
            .replace(/\.(\d{3})(\d)/, '.$1-$2');
    }

    if (tipo === 'telefone') {
        const n = d.slice(0, 11);
        if (n.length <= 2) return n.length ? `(${n}` : '';
        if (n.length <= 6) return `(${n.slice(0, 2)}) ${n.slice(2)}`;
        if (n.length <= 10) return `(${n.slice(0, 2)}) ${n.slice(2, 6)}-${n.slice(6)}`;
        return `(${n.slice(0, 2)}) ${n.slice(2, 7)}-${n.slice(7)}`;
    }

    return valor;
};

/**
 * Gera uma senha aleatória de 12 caracteres (letras e números, sem os que se confundem: 0/O, 1/l/I).
 * Usa o gerador criptográfico do navegador e garante ao menos uma letra e um número.
 */
window.gerarSenha = () => {
    const letras = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
    const numeros = '23456789';
    const sorteio = (alfabeto) => alfabeto[crypto.getRandomValues(new Uint32Array(1))[0] % alfabeto.length];

    const caracteres = [sorteio(letras), sorteio(numeros)];
    while (caracteres.length < 12) caracteres.push(sorteio(letras + numeros));

    // Embaralha para a letra e o número garantidos não ficarem sempre no começo.
    for (let i = caracteres.length - 1; i > 0; i--) {
        const j = crypto.getRandomValues(new Uint32Array(1))[0] % (i + 1);
        [caracteres[i], caracteres[j]] = [caracteres[j], caracteres[i]];
    }

    return caracteres.join('');
};
