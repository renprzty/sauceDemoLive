export default {
    content: ['./resources/views/**/*.blade.php', './resources/js/**/*.js'],
    theme: { extend: {
        colors: { ink: '#142c29', accent: '#225e4e', paper: '#f7f8f2', pass: '#226443', fail: '#942e34', blocked: '#795311' },
        fontFamily: { sans: ['Report Sans','Arial','sans-serif'], mono: ['Report Mono','monospace'] },
        borderRadius: { report: '8px' }, boxShadow: { sheet: '0 8px 24px #132d281c' },
    } },
};
