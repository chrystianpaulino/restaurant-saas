<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ config('app.name', 'Restaurant SaaS') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-gray-950 text-white antialiased overflow-x-hidden">
    <div class="relative flex flex-col min-h-screen overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(closest-side_at_20%_20%,rgba(245,158,11,0.35),transparent_55%),radial-gradient(closest-side_at_80%_30%,rgba(34,197,94,0.22),transparent_55%),radial-gradient(closest-side_at_40%_90%,rgba(56,189,248,0.18),transparent_55%)]"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-black/40 via-black/20 to-black"></div>

        <header class="relative z-10 mx-auto max-w-5xl px-4 sm:px-6 pt-8 sm:pt-10">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 rounded-xl bg-orange-500/15 border border-orange-500/30 flex items-center justify-center">
                        <span class="text-orange-400 font-bold">R</span>
                    </div>
                    <div>
                        <div class="text-sm text-gray-300">Restaurant SaaS</div>
                        <div class="text-lg font-semibold leading-tight">Pedidos em tempo real</div>
                    </div>
                </div>

                <a href="/admin/login" class="hidden sm:inline-flex items-center rounded-xl px-4 py-2 border border-white/10 bg-white/5 hover:bg-white/10 transition-colors">
                    Acessar Admin
                </a>
            </div>
        </header>

        <main class="relative z-10 mx-auto max-w-5xl px-4 sm:px-6 flex-1 pt-10 sm:pt-12 pb-6 sm:pb-8">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-10 items-center">
                <section>
                    <div class="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-4 py-2 text-xs sm:text-sm text-gray-200">
                        <span class="h-2 w-2 rounded-full bg-orange-400"></span>
                        Multi-tenant por subdominio + PIX
                    </div>

                    <h1 class="mt-6 text-3xl sm:text-4xl md:text-5xl font-bold tracking-tight">
                        Transforme pedidos em experiencias rapidas.
                    </h1>

                    <p class="mt-4 text-gray-300 text-sm sm:text-base leading-relaxed max-w-xl">
                        O kiosk recebe pedidos e gera PIX. O KDS e o Display acompanham o status em tempo real, com comunicacao via websockets.
                    </p>

                    <div class="mt-7 flex flex-col sm:flex-row gap-3">
                        <a href="/kiosk" class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-orange-500 px-5 py-3 font-semibold hover:bg-orange-400 transition-colors">
                            Abrir Kiosk
                        </a>
                        <a href="/kds" class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl bg-white/5 px-5 py-3 font-semibold border border-white/10 hover:bg-white/10 transition-colors">
                            Abrir KDS
                        </a>
                    </div>

                    <div class="mt-5 text-sm text-gray-400">
                        Dica: acesse tambem <a class="text-orange-300 underline underline-offset-4" href="/display">Display</a>.
                    </div>
                </section>

                <aside class="bg-white/5 border border-white/10 rounded-2xl p-4 sm:p-6 shadow-[0_0_0_1px_rgba(255,255,255,0.03)]">
                    <div class="flex items-start justify-between gap-6">
                        <div>
                            <div class="text-sm text-gray-300">Acesso rapido</div>
                            <div class="text-lg font-semibold mt-1">Ambientes da aplicacao</div>
                        </div>
                        <div class="hidden sm:block text-right">
                            <div class="text-xs text-gray-400">Status</div>
                            <div class="text-sm font-semibold text-green-400">Operacional</div>
                        </div>
                    </div>

                    <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-2 sm:gap-3">
                        <a href="/kds" class="rounded-xl border border-white/10 bg-black/20 hover:bg-black/30 transition-colors p-4">
                            <div class="text-sm text-gray-300">KDS</div>
                            <div class="mt-1 font-semibold">Cozinha</div>
                            <div class="mt-1 text-xs text-gray-400">Atualiza status</div>
                        </a>
                        <a href="/display" class="rounded-xl border border-white/10 bg-black/20 hover:bg-black/30 transition-colors p-4">
                            <div class="text-sm text-gray-300">Display</div>
                            <div class="mt-1 font-semibold">TV publica</div>
                            <div class="mt-1 text-xs text-gray-400">Pedidos ativos</div>
                        </a>
                        <a href="/admin/login" class="rounded-xl border border-white/10 bg-black/20 hover:bg-black/30 transition-colors p-4">
                            <div class="text-sm text-gray-300">Admin</div>
                            <div class="mt-1 font-semibold">Restaurant</div>
                            <div class="mt-1 text-xs text-gray-400">Menu + pedidos</div>
                        </a>
                        <a href="/master/login" class="rounded-xl border border-white/10 bg-black/20 hover:bg-black/30 transition-colors p-4">
                            <div class="text-sm text-gray-300">Master</div>
                            <div class="mt-1 font-semibold">SaaS</div>
                            <div class="mt-1 text-xs text-gray-400">Tenants + users</div>
                        </a>
                    </div>

                    <div class="mt-5 pt-5 border-t border-white/10 text-sm text-gray-400">
                        Para testes locais, talvez voce precise configurar o host/subdominio para o tenant.
                    </div>
                </aside>
            </div>

            <section class="mt-10 sm:mt-12 grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-4">
                <div class="rounded-2xl border border-white/10 bg-white/5 p-4 sm:p-5">
                    <div class="text-orange-400 font-semibold">1. Pedido</div>
                    <div class="mt-2 text-gray-300 text-sm">O kiosk lista o menu e cria o pedido.</div>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-4 sm:p-5">
                    <div class="text-orange-400 font-semibold">2. Pagamento</div>
                    <div class="mt-2 text-gray-300 text-sm">O PIX e confirmado (poll ou webhook) e o pedido avanca.</div>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 p-4 sm:p-5">
                    <div class="text-orange-400 font-semibold">3. Tempo real</div>
                    <div class="mt-2 text-gray-300 text-sm">KDS e Display recebem updates via websockets.</div>
                </div>
            </section>
        </main>

        <footer class="relative z-10 mx-auto max-w-5xl px-4 sm:px-6 pb-6 sm:pb-8 text-sm text-gray-500">
            <div class="flex flex-col sm:flex-row gap-2 sm:items-center sm:justify-between">
                <div>(c) {{ now()->year }} Restaurant SaaS. Todos os direitos reservados.</div>
                <div class="flex items-center gap-3">
                    <a href="/kiosk" class="text-gray-400 hover:text-white transition-colors">Kiosk</a>
                    <a href="/kds" class="text-gray-400 hover:text-white transition-colors">KDS</a>
                    <a href="/display" class="text-gray-400 hover:text-white transition-colors">Display</a>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>

