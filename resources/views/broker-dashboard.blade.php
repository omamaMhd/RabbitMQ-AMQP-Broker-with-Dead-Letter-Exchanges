<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RabbitMQ AMQP Broker Sandbox</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen font-sans">

    <div class="container mx-auto px-4 py-8 max-w-4xl">
        
        <header class="border-b border-slate-700 pb-4 mb-8">
            <span class="text-xs font-bold text-cyan-400 tracking-widest uppercase">Advanced Distributed Systems Lab</span>
            <h1 class="text-3xl font-extrabold text-white mt-1">RabbitMQ AMQP Broker with DLX Layout</h1>
        </header>

        @if(session('success'))
            <div class="bg-emerald-500/20 border border-emerald-500 text-emerald-300 p-4 rounded-lg mb-6">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <div class="bg-slate-800 border border-slate-700 rounded-xl p-6 shadow-xl">
                <h2 class="text-lg font-bold text-white mb-4 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-cyan-400 animate-pulse"></span>
                    Interactive Core Producer
                </h2>
                <p class="text-slate-400 text-sm mb-6">انقر على الأزرار أدناه لضخ رسائل اختبارية حية ومعاينة استجابة الـ System Queue.</p>

                <form action="{{ route('broker.publish') }}" method="POST" class="space-y-4">
                    @csrf
                    
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Routing Key</label>
                        <select name="routing_key" class="w-full bg-slate-950 border border-slate-700 rounded-lg px-3 py-2 text-slate-200 focus:outline-none focus:border-cyan-500 text-sm">
                            <option value="order.logistics">order.logistics (المستودعات والشحن)</option>
                            <option value="order.billing">order.billing (الفواتير والحسابات)</option>
                        </select>
                    </div>

                    <div class="pt-2">
                        <button type="submit" name="payload" value="Valid Transaction: Invoice Approved Successfully" 
                                class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm cursor-pointer shadow-md shadow-emerald-900/20">
                            Publish Valid Payload (ACK)
                        </button>
                    </div>

                    <div>
                        <button type="submit" name="payload" value="Corrupt Payload Data detected: Malformed structure" 
                                class="w-full bg-rose-600 hover:bg-rose-500 text-white font-semibold py-2.5 px-4 rounded-lg transition text-sm cursor-pointer shadow-md shadow-rose-900/20">
                            Publish Poison Payload (NACK -> DLX)
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-slate-800 border border-slate-700 rounded-xl p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-lg font-bold text-white mb-3">System Blueprint Standards</h2>
                    <p class="text-slate-400 text-sm leading-relaxed mb-4">
                        عند النقر على الزر <span class="text-emerald-400 font-semibold">الأخضر</span>، يعالج الـ Worker العملية بنجاح ويرسل <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 px-1.5 py-0.5 rounded text-xs">ACK</span> ليحذفها السيرفر فوراً.
                    </p>
                    <p class="text-slate-400 text-sm leading-relaxed">
                        عند النقر على الزر <span class="text-rose-400 font-semibold">الأحمر</span>، يكتشف الكود أن النص يحتوي على كود الفساد المالي، فيطلق <span class="bg-rose-500/10 text-rose-400 border border-rose-500/20 px-1.5 py-0.5 rounded text-xs">NACK</span> ليقوم بروتوكول AMQP بتحويلها تلقائياً إلى الـ <span class="text-rose-400 underline decoration-wavy">Dead-Letter Exchange (DLX)</span>.
                    </p>
                </div>
                
                <div class="mt-6 border-t border-slate-700 pt-4 text-xs text-slate-500 flex justify-between items-center">
                    <span>Broker Port: 5672</span>
                    <span>Management View: 15672</span>
                </div>
            </div>

        </div>
    </div>

</body>
</html>