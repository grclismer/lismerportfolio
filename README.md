# React + Vite

## Contact form with PHP Mailer

The React form posts to `/api/contact`. Locally, Vite proxies that request to
`php-api/contact.php`. In production, Vercel Services routes it to the PHP
container defined in `php-api/Dockerfile`; the Vite frontend and PHP API deploy
together from this repository. Vercel's Container Runtime and Services are
currently in beta ([Container Runtime](https://vercel.com/docs/functions/runtimes/container),
[Services](https://vercel.com/docs/services)).

### Run the contact form locally

1. Install PHP and Composer (XAMPP's PHP works on Windows), then run
   `composer install` from the repository root.
2. Copy `.env.example` to `.env` if you do not already have a local `.env`.
   Set `GMAIL_APP_PASSWORD` to a Google App Password. Keep `.env` private; it is
   ignored by Git.
3. In one terminal at the repository root, start the PHP server:
   `C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .`
4. In a second terminal, run `npm run dev`. The form now reaches PHPMailer
   through the Vite proxy.

Enable 2-Step Verification on the Gmail account before creating its App
Password. The app password is only read by PHP and must never be placed in a
`VITE_` variable or browser code.

### Deploy on Vercel

The root `vercel.json` declares the Vite frontend and PHP container as services
and routes `/api/contact` to the PHP service. Push the repository to the Vercel
project to deploy both services together; no PHP terminal or separate PHP host
is needed for visitors.

Add these server-side environment variables in the Vercel project settings:

- `GMAIL_USER`
- `GMAIL_APP_PASSWORD`
- `CONTACT_TO_EMAIL`
- `CONTACT_ALLOWED_ORIGINS` — comma-separated exact site origins, including
  `https://lismerjohnnadonza.vercel.app` and any custom domain

Set the variables for the Production environment (and Preview too if you want
to test preview deployments), then redeploy. Keep the Gmail App Password
private; never use a `VITE_` variable for SMTP credentials. The frontend calls
the same-origin `/api/contact` route, so `VITE_CONTACT_API_URL` is not needed.
PHPMailer uses Gmail SMTP over SSL on port 465.

This template provides a minimal setup to get React working in Vite with HMR and some Oxlint rules.

Currently, two official plugins are available:

- [@vitejs/plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react) uses [Oxc](https://oxc.rs)
- [@vitejs/plugin-react-swc](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react-swc) uses [SWC](https://swc.rs/)

## React Compiler

The React Compiler is enabled on this template. See [this documentation](https://react.dev/learn/react-compiler) for more information.

Note: This will impact Vite dev & build performances.
You can also try [the experimental native React Compiler support in plugin-react](https://github.com/vitejs/vite-plugin-react/blob/main/packages/plugin-react/README.md#rust-react-compiler) by using `compiler: true` in the plugin options instead of using the Babel plugin.

## Expanding the Oxlint configuration

If you are developing a production application, we recommend using TypeScript with type-aware lint rules enabled. Check out the [TS template](https://github.com/vitejs/vite/tree/main/packages/create-vite/template-react-ts) for information on how to integrate TypeScript and Oxlint's TypeScript related rules in your project.
