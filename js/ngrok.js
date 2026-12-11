coordsButton.onclick = function () {
    coords.select();
    document.execCommand('copy');
    coords.append('');
};

$('textarea.styleCoordes').css({
    'background-color': 'transparent',
    'width': '420px',
    'height': '28px',
    'border': '1px solid #26ac9d',
    'float': 'left',
    'color': '#00FF00',
    'line-height': '22px',
    'fontSize': '14px',
    'text-align': 'center',
    'resize': 'none'
});

$('div.styleCoordesButton').css({
    'width': '62px',
    'height': '28px',
    'background-color': 'transparent',
    'border': '1px solid #26ac9d',
    'color': '#FFF',
    'float': 'left',
    'cursor': 'pointer',
    'fontSize': '14px',
    'text-align': 'center',
    'line-height': '26px'
});