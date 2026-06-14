# 🐇 RabbitMQ AMQP Broker with Dead-Letter Exchanges (DLX)

> Laravel + PHP + RabbitMQ — نظام توزيع رسائل متقدم مع معالجة الرسائل الفاسدة تلقائياً

---

## 📌 نظرة عامة

هذا المشروع يُحاكي بيئة **Logistics & Warehousing Broker** حقيقية، حيث يتم توزيع رسائل الفواتير والشحن عبر **RabbitMQ** باستخدام **Topic Exchange**، مع توجيه الرسائل الفاسدة تلقائياً إلى **Dead-Letter Exchange (DLX)**.

---

## 🛠️ التقنيات المستخدمة

| التقنية | الإصدار | الدور |
|---|---|---|
| PHP | 8.x | لغة البرمجة الرئيسية |
| Laravel | 10.x | الـ Framework |
| RabbitMQ | 3.13.7 | الـ Message Broker |
| php-amqplib | ^3.x | مكتبة AMQP لـ PHP |
| Docker | latest | تشغيل RabbitMQ في Container |
| Erlang | 26.x | بيئة تشغيل RabbitMQ |

---

## 🏗️ المعمارية (Architecture)

```
[Laravel Producer]
       │
       │  publishToExchange(routingKey, payload)
       ▼
[main_topic_exchange]  ← Topic Exchange
       │
       │  Binding: order.*
       ▼
[main_orders_queue]  ← x-dead-letter-exchange مربوط بـ
       │
       ├── ✅ Valid Payload → ACK → تُحذف من الطابور
       │
       └── ❌ Corrupt Payload → NACK (requeue=false)
                                        │
                                        ▼
                           [my_dead_letter_exchange]
                                        │
                                        ▼
                              [dead_letter_queue]  ← تتراكم هنا للمراجعة
```

---

## 📂 هيكل الملفات

```
app/
├── Console/
│   └── Commands/
│       └── RabbitMQConsume.php     ← Artisan Command لتشغيل الـ Consumer
├── Http/
│   └── Controllers/
│       └── OrderBrokerController.php ← Controller الواجهة
└── Services/
    └── RabbitMqRouter.php          ← منطق RabbitMQ (Exchange, ACK, NACK, DLX)

resources/views/
└── broker-dashboard.blade.php      ← واجهة الـ Sandbox التفاعلية

routes/
└── web.php                         ← تعريف الـ Routes
```

---

## ⚙️ المتطلبات

- PHP >= 8.1
- Composer
- Docker Desktop (لتشغيل RabbitMQ)
- Laravel 10+

---

## 🚀 طريقة التشغيل

### الخطوة 1 — تثبيت المشروع

```bash
git clone <repo-url>
cd RabbitMQ
composer install
cp .env.example .env
php artisan key:generate
```

### الخطوة 2 — تثبيت مكتبة AMQP

```bash
composer require php-amqplib/php-amqplib
```

### الخطوة 3 — تشغيل RabbitMQ عبر Docker

```bash
docker run -d \
  --name rabbitmq \
  -p 5672:5672 \
  -p 15672:15672 \
  rabbitmq:3-management
```

> انتظر 10 ثواني حتى يكتمل التشغيل.

### الخطوة 4 — تشغيل Laravel

افتح Terminal أول:

```bash
php artisan serve
```

### الخطوة 5 — تشغيل الـ Consumer

افتح Terminal ثاني:

```bash
php artisan rabbitmq:consume
```

يجب أن ترى:
```
[*] Waiting for logistics orders. To exit press CTRL+C
```

---

## 🌐 الوصول للواجهة

| الخدمة | الرابط |
|---|---|
| Laravel App | http://localhost:8000 |
| RabbitMQ Management UI | http://localhost:15672 |

**بيانات دخول RabbitMQ:**
- Username: `guest`
- Password: `guest`

---

## 🧪 سيناريوهات الاختبار

### ✅ سيناريو 1 — رسالة صحيحة (ACK)

1. افتح http://localhost:8000
2. اختر أي Routing Key
3. اضغط **Publish Valid Payload (ACK)**

**النتيجة المتوقعة في Terminal:**
```
[x] Received payload: {"payload":"Valid Transaction..."}
[RabbitMQ ACK] Successfully processed message: Valid Transaction...
```

**في Management UI:** `main_orders_queue` = 0 messages ✅

---

### ❌ سيناريو 2 — رسالة فاسدة (NACK → DLX)

1. افتح http://localhost:8000
2. اضغط **Publish Poison Payload (NACK → DLX)**

**النتيجة المتوقعة في Terminal:**
```
[x] Received payload: {"payload":"Corrupt Payload Data..."}
[RabbitMQ NACK] Message failed validation. Evicting to Dead-Letter Exchange!
```

**في Management UI:** `dead_letter_queue` = 1 message ✅

---

## 🔑 المفاهيم الأساسية

### AMQP Protocol
بروتوكول تبادل الرسائل بين الأنظمة الموزعة بشكل غير متزامن (Async).

### Topic Exchange
نوع من الـ Exchanges يوزع الرسائل بناءً على الـ Routing Key باستخدام أنماط مثل `order.*`.

### ACK / NACK
- **ACK (Acknowledgment):** تأكيد معالجة الرسالة بنجاح → تُحذف من الطابور.
- **NACK (Negative Acknowledgment):** فشل المعالجة → تُحوَّل للـ DLX إذا كان `requeue=false`.

### Dead-Letter Exchange (DLX)
Exchange خاص يستقبل الرسائل الفاسدة أو المرفوضة تلقائياً ويحفظها في `dead_letter_queue` للمراجعة.

---

## 🔧 الـ Routes

| Method | Route | الوظيفة |
|---|---|---|
| GET | `/` | عرض الواجهة |
| POST | `/broker/publish` | إرسال رسالة للـ Exchange |

---

## 📊 Queues في RabbitMQ

| Queue | النوع | الوظيفة |
|---|---|---|
| `main_orders_queue` | Classic + DLX | الطابور الرئيسي لاستقبال الأوردرات |
| `dead_letter_queue` | Classic | تجميع الرسائل الفاسدة |

---

## 🐳 أوامر Docker المفيدة

```bash
# تشغيل الكونتينر
docker start rabbitmq

# إيقاف الكونتينر
docker stop rabbitmq

# حذف الكونتينر بالكامل
docker rm -f rabbitmq

# مشاهدة اللوقات
docker logs rabbitmq
```

---

## 📚 المصادر

- [RabbitMQ Official Docs](https://www.rabbitmq.com/documentation.html)
- [php-amqplib GitHub](https://github.com/php-amqplib/php-amqplib)
- [AMQP 0-9-1 Protocol](https://www.rabbitmq.com/amqp-0-9-1-reference.html)
- [Dead Letter Exchanges](https://www.rabbitmq.com/dlx.html)