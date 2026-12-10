=== Plugkind Site Chat ===
Contributors: eklentim, freemius
Tags: live chat, woocommerce, customer support, customer messages, chat widget
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Offer unlimited on-site chat and answer in your WordPress inbox. WooCommerce conversations show the product image and SKU.

== Description ==

A shopper looking at a shelf can ask about its dimensions without leaving the product page. You see their question, the WooCommerce product image and its stock code (SKU) together. Site Chat uses the image already assigned to the product on your site. No separate image upload is needed.

Visitors and guests can continue the same conversation as they move from page to page. Answer from the inbox in your WordPress dashboard. The free directory edition has no paid quota on conversations, staff replies or total messages. Ordinary spam protection applies.

= Reply from an email notification =

When first-message notifications are enabled, Site Chat emails the address chosen by the administrator. Follow the link in that email and sign in to the store with an authorized WordPress account. The link opens the matching conversation under Site Chat → Inbox. Read the visitor’s question, check the product and SKU when available, type your reply and select Send. The visitor sees the reply in the on-site chat.

= What you can do for free =

* Place a chat bubble on your site or use the [plugkind_chat] shortcode. Set its colours, welcome message and position.
* Add an “Ask about this product” button on WooCommerce product pages. The inbox shows the product context, thumbnail and SKU when available.
* Receive one email with a direct inbox link when a visitor starts a new conversation. This has no daily limit. Further messages in the same conversation stay in the inbox.
* Open waiting and answered conversations, see unread counts and read receipts, and reply while the chat is open.
* Use the plugin as general site chat without WooCommerce. Translation updates are distributed by WordPress.org.

[Try the Site Chat example in the Plugkind demos](https://plugkind.com/#demo).

= Optional Pro edition =

The separate Pro edition connects Site Chat to the [Plugkind Android app on Google Play](https://play.google.com/store/apps/details?id=com.plugkind.app). Pair a phone from Tools > Plugkind App and give staff chat access to read and reply from the app. Pro also adds alerts for later messages in an existing conversation. Configure staff email, mobile push, Telegram or a webhook. A staff email opens the conversation in the inbox. When customer reply emails are enabled, a button opens the storefront chat again; guests can continue their own thread in the same browser. Email timing depends on the quiet interval configured by the store.

Pro also offers saved replies, WhatsApp link integration and an optional assistant that uses the store's own Anthropic API key. The Android app shows installed Plugkind plugins, their versions and licences. Available controls depend on the connected plugin and the staff member's permissions. [See the Plugkind product details](https://plugkind.com/#demo).

= Türkçe tanıtım =

Ziyaretçileriniz sayfadan ayrılmadan soru sorsun. Mesajları WordPress panelinizden yanıtlayın. WooCommerce ürün sayfalarından gelen sorularda, varsa ürün görselini ve stok kodunu aynı konuşmada görün.

Ücretsiz sürümde sohbet ve yanıt sayısı sınırsızdır. Her yeni konuşmanın ilk mesajı için e-posta bildirimi alabilirsiniz. Sohbet balonunun rengini, konumunu ve karşılama mesajını mağazanıza göre düzenleyin.

Ayrı Pro sürümü, Plugkind Android uygulamasından yanıt verme, hazır yanıtlar ve gelişmiş bildirimler sunar.

= Yönetici panelinden ve telefondan yanıt verme =

Go Dekor örneğinde bir ziyaretçi ürün sayfasından soru sorduğunda, yeni sohbetin ilk mesajı için bildirim açıksa yöneticinin belirlediği adrese e-posta gelir. E-postadaki bağlantıya tıklayın. Gerekiyorsa yetkili WordPress hesabınızla giriş yapın. Bağlantı doğrudan ilgili konuşmayı açar. Ürün görselini ve stok kodunu kontrol edin, yanıtınızı yazıp Gönder’e basın. Ziyaretçi yanıtı sitedeki sohbet penceresinde görür. Yönetici panelindeki Site Chat gelen kutusundan bekleyen ve yanıtlanan görüşmeleri de takip edebilirsiniz.

Pro sürümünde yetkili ekip üyeleri, telefonu mağazayla eşleştirdikten sonra [Google Play’deki Plugkind uygulamasından](https://play.google.com/store/apps/details?id=com.plugkind.app) sohbetleri okuyup yanıtlayabilir. Uygulamada bağlı Plugkind eklentilerinin sürüm ve lisans bilgileri de görülebilir.

== Screenshots ==

1. English customer chat. A shopper asks how deep the Go Dekor shelf is and reads the store’s reply.
2. English WordPress inbox. The store sees the shopper’s question, product photo and SKU, and replies in the same thread.
3. Türkçe müşteri sohbeti. Ziyaretçi Go Dekor rafının derinliğini sorar ve mağazanın yanıtını okur.
4. Türkçe yönetici gelen kutusu. Mağaza, ürün fotoğrafı ve stok koduyla birlikte soruyu görür ve aynı konuşmada yanıtlar.

== Installation ==

1. Install and activate the plugin.
2. The chat bubble appears on your site. Open Site Chat → Settings to set your name, colours and welcome message.
3. Answer messages under Site Chat → Inbox.

== Frequently Asked Questions ==

= Do I need an external account? =
No. Visitors and staff can use the web chat and WordPress inbox without a Freemius account. Conversations are stored in your WordPress database.

= Does it work without WooCommerce? =
Yes. Without WooCommerce it works as a general site chat; product context is a WooCommerce feature.

= Does the AI assistant cost anything? =
The AI assistant (Pro) uses your own Claude API key from Anthropic, billed by Anthropic for what you use. It stays off until you enter a key.

== External services ==

The chat and its WordPress inbox run on the store's own site. The free edition does not include the mobile chat connector.

The bundled Freemius SDK provides optional account and licensing services. If an administrator opts in, Freemius can receive the administrator's email and information about the installation, including its URL and software versions. [Freemius privacy policy](https://freemius.com/privacy/) and [terms](https://freemius.com/terms/).
The Pro version can send data to services you configure yourself: the Anthropic Claude API (api.anthropic.com) for the AI assistant – the conversation, product and store information are sent when the assistant answers (https://www.anthropic.com/legal/privacy); Telegram (api.telegram.org) and your webhook URL for new-message alerts – visitor name, page and message.

Plugkind mobile app (Pro): only when you pair a phone with the QR code under Tools → Plugkind App, the app talks to your own site. For devices with push enabled, security notifications (for example, an explicitly requested sign-in approval) and Pro chat alerts use the Plugkind delivery service on plugkind.com (https://plugkind.com/privacy/) and Google Firebase Cloud Messaging: the phone's notification token, your site address, a short title and text (for example the customer's name).

== Changelog ==

= 1.0.6 =
* Verify customer chat requests, sanitize submitted settings and strengthen protection against new-conversation spam.
* Use WordPress.org language packs for translations.

= 1.0.5 =
* Email the store about the first message of each new conversation, without a daily quota. The administrator can choose the address or turn these emails off.

= 1.0.4 =
* The directory edition includes unlimited site conversations and staff replies in WordPress.
* Keep the chat panel compact on desktop and mobile. The header and close button stay visible on narrow screens and when the mobile keyboard opens.
* Close with the header button or Escape and return focus to the button that opened the chat.

= 1.0.3 =
* Choose whether to disable Pro features, use them only in the inbox and staff notifications, or enable selected customer-facing features.
* Exclude quote, contact and other pages from customer-facing Pro features by page ID. Existing chat appearance, conversation data and site links remain in place in compatibility mode.
* Use the shared Plugkind app connector without replacing a newer connector from another plugin.


= 1.0.2 =
* Added the mobile companion integration; mobile chat is supplied by the separate Pro edition.

= 1.0.1 =
* A server without a working mail function no longer stops chats from being saved.

= 1.0.0 =
* First release.
