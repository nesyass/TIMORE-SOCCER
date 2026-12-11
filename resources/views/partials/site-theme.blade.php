<link rel="stylesheet" href="{{ asset('assets/site/css/theme.css') }}">
<script src="{{ asset('assets/site/js/theme.js') }}"></script>
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        theme: {
            extend: {
                fontFamily: {
                    sans: ['Inter', 'sans-serif'],
                    display: ['Barlow Condensed', 'sans-serif'],
                },
                colors: {
                    dark: {
                        bg: 'rgb(var(--site-bg) / <alpha-value>)',
                        surface: 'rgb(var(--site-surface) / <alpha-value>)',
                        card: 'rgb(var(--site-card) / <alpha-value>)',
                        input: 'rgb(var(--site-input) / <alpha-value>)',
                        border: 'rgb(var(--site-border) / <alpha-value>)',
                    },
                    gray: {
                        200: 'rgb(var(--site-text-emphasis) / <alpha-value>)',
                        300: 'rgb(var(--site-text-secondary) / <alpha-value>)',
                        400: 'rgb(var(--site-muted) / <alpha-value>)',
                        500: 'rgb(var(--site-muted) / <alpha-value>)',
                    },
                    gold: {
                        DEFAULT: '#F6B926',
                        hover: '#E0A415',
                    },
                },
            },
        },
    };
</script>
