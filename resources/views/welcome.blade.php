<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">

        <title>alerthis thapthanhospital</title>

        <style>
            :root {
                color-scheme: light;
                --bg: #f7fbfa;
                --surface: #ffffff;
                --surface-soft: #eef8f6;
                --text: #10231f;
                --muted: #5e716d;
                --accent: #0f9f8f;
                --accent-dark: #087669;
                --ring: rgba(15, 159, 143, 0.22);
                --shadow: 0 24px 80px rgba(16, 35, 31, 0.12);
            }

            * {
                box-sizing: border-box;
            }

            html,
            body {
                min-height: 100%;
            }

            body {
                margin: 0;
                font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
                color: var(--text);
                background:
                    radial-gradient(circle at 15% 15%, rgba(15, 159, 143, 0.16), transparent 32rem),
                    radial-gradient(circle at 85% 80%, rgba(8, 118, 105, 0.14), transparent 28rem),
                    linear-gradient(135deg, #fbfefd 0%, var(--bg) 48%, #edf7f5 100%);
            }

            main {
                display: grid;
                min-height: 100vh;
                padding: 2rem;
                place-items: center;
            }

            .welcome {
                width: min(100%, 54rem);
                padding: clamp(2rem, 7vw, 5rem);
                overflow: hidden;
                position: relative;
                text-align: center;
                background: rgba(255, 255, 255, 0.82);
                border: 1px solid rgba(15, 159, 143, 0.16);
                border-radius: 1.5rem;
                box-shadow: var(--shadow);
                backdrop-filter: blur(18px);
            }

            .welcome::before {
                content: "";
                width: 13rem;
                height: 13rem;
                position: absolute;
                top: -6.5rem;
                right: -4rem;
                border-radius: 999px;
                background: var(--surface-soft);
                box-shadow: 0 0 0 1.5rem rgba(15, 159, 143, 0.05);
            }

            .mark {
                display: inline-grid;
                width: 4.5rem;
                height: 4.5rem;
                margin-bottom: 1.75rem;
                place-items: center;
                position: relative;
                color: var(--surface);
                background: linear-gradient(135deg, var(--accent), var(--accent-dark));
                border-radius: 1.25rem;
                box-shadow: 0 16px 36px var(--ring);
            }

            .mark::before,
            .mark::after {
                content: "";
                position: absolute;
                background: currentColor;
                border-radius: 999px;
            }

            .mark::before {
                width: 2rem;
                height: 0.45rem;
            }

            .mark::after {
                width: 0.45rem;
                height: 2rem;
            }

            h1 {
                margin: 0;
                font-size: clamp(2.45rem, 6vw, 5rem);
                font-weight: 800;
                line-height: 1.02;
                letter-spacing: 0;
            }

            .name {
                display: block;
                color: var(--accent-dark);
            }


            @media (max-width: 640px) {
                main {
                    padding: 1rem;
                }

                .welcome {
                    border-radius: 1rem;
                }
            }
        </style>
    </head>
    <body>
        <main aria-label="Welcome">
            <section class="welcome">
                <div class="mark" aria-hidden="true"></div>
                <h1>
                    alerthis
                    <span class="name">thapthanhospital</span>
                </h1>
            </section>
        </main>
    </body>
</html>