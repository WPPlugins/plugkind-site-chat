<?php
/**
 * Front-end widget: floating bubble + panel, "Ask about this product" button, [plugkind_chat] shortcode.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

final class PKSC_Front {
	static function boot() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'product_button' ) );
		add_shortcode( 'plugkind_chat', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_ajax_pksc_pos', array( __CLASS__, 'pos' ) );
	}
	static function ctx() {
		if ( function_exists( 'is_product' ) && is_product() ) return 'p:' . get_queried_object_id();
		return (string) apply_filters( 'pksc_page_context', 'g' );
	}
	static function assets() {
		if ( is_admin() ) return;
		$o = PKSC::o();
		wp_register_style( 'pksc', false, array(), PKSC_VER );
		wp_enqueue_style( 'pksc' );
		wp_add_inline_style( 'pksc', self::css( $o ) );
		wp_register_script( 'pksc', false, array(), PKSC_VER, true );
		wp_enqueue_script( 'pksc' );
		$u = wp_get_current_user();
		$cfg = apply_filters( 'pksc_front_cfg', array(
			'ajax' => admin_url( 'admin-ajax.php' ), 'ctx' => self::ctx(), 'brand' => $o['brand'], 'hello' => $o['hello'],
			'bubble' => (int) $o['bubble'], 'ask' => (int) $o['ask_contact'] && ! is_user_logged_in(),
			'logged' => is_user_logged_in() ? 1 : 0, 'name' => $u && $u->exists() ? $u->display_name : '',
			'credit' => '', 'side' => 'left' === $o['side'] ? 'l' : 'r',
			'drag' => ( ! empty( $o['drag'] ) && current_user_can( 'manage_options' ) ) ? wp_create_nonce( 'pksc_pos' ) : '',
			't' => array(
				'ph' => __( 'Write your message…', 'plugkind-site-chat' ), 'send' => __( 'Send', 'plugkind-site-chat' ), 'name' => __( 'Your name', 'plugkind-site-chat' ),
				'email' => __( 'Contact e-mail (optional)', 'plugkind-site-chat' ), 'about' => __( 'You are asking about:', 'plugkind-site-chat' ),
				'read' => __( 'Read', 'plugkind-site-chat' ), 'sent' => __( 'Sent', 'plugkind-site-chat' ), 'err' => __( 'The message could not be sent. Please try again.', 'plugkind-site-chat' ),
				'chat' => __( 'Chat with us', 'plugkind-site-chat' ), 'close' => __( 'Close', 'plugkind-site-chat' ),
				'ai' => __( 'Assistant', 'plugkind-site-chat' ), 'drag' => __( 'Drag to move up or down, double-click to switch sides (only you see this)', 'plugkind-site-chat' ), 'saved' => __( 'Saved', 'plugkind-site-chat' ),
			),
		) );
		wp_add_inline_script( 'pksc', 'window.pkscF=' . wp_json_encode( $cfg ) . ';' . self::js() );
	}
	static function pos() {
		check_ajax_referer( 'pksc_pos', 'n' );
		if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( null, 403 );
		$o = get_option( 'pksc_opts', array() ); $o = is_array( $o ) ? $o : array();
		if ( isset( $_POST['bottom'] ) ) $o['bottom'] = min( 600, absint( $_POST['bottom'] ) );
		if ( isset( $_POST['side'] ) ) $o['side'] = 'left' === sanitize_key( wp_unslash( $_POST['side'] ) ) ? 'left' : 'right';
		update_option( 'pksc_opts', $o, false );
		wp_send_json_success();
	}
	static function product_button() {
		echo '<button type="button" class="pksc-ask button" data-pksc-open="1">💬 ' . esc_html__( 'Ask about this product', 'plugkind-site-chat' ) . '</button>';
	}
	static function shortcode( $a ) {
		$a = shortcode_atts( array( 'label' => __( 'Chat with us', 'plugkind-site-chat' ) ), $a, 'plugkind_chat' );
		return '<button type="button" class="pksc-ask button" data-pksc-open="1">💬 ' . esc_html( $a['label'] ) . '</button>';
	}
	static function css( $o ) {
		$c = sanitize_hex_color( $o['color'] ) ? sanitize_hex_color( $o['color'] ) : '#c2410c';
		$h = sanitize_hex_color( $o['head'] ) ? sanitize_hex_color( $o['head'] ) : '#1f3d3a';
		$b = min( 600, absint( $o['bottom'] ) );
		return ':root{--pksc-c:' . $c . ';--pksc-h:' . $h . ';--pksc-b:' . $b . 'px}
#pkscB{position:fixed;right:18px;bottom:clamp(env(safe-area-inset-bottom,0px),var(--pksc-b),calc(100vh - 108px));width:58px;height:58px;border-radius:50%;background:var(--pksc-c);color:#fff;border:0;box-shadow:0 6px 20px rgba(0,0,0,.25);cursor:pointer;z-index:99998;font-size:26px;line-height:58px;text-align:center;padding:0}
#pkscB .n{position:absolute;top:-3px;right:-3px;background:#dc2626;color:#fff;border-radius:10px;font-size:12px;line-height:18px;min-width:18px;padding:0 4px;display:none}
#pkscP{
 --pksc-top:calc(12px + env(safe-area-inset-top,0px));
 --pksc-gap:calc(12px + env(safe-area-inset-bottom,0px));
 --pksc-screen:var(--pksc-visible-height,100vh);
 --pksc-anchor:clamp(var(--pksc-gap),calc(var(--pksc-b) + 70px),calc(var(--pksc-screen) - var(--pksc-top) - 340px));
 position:fixed;top:auto;right:max(12px,env(safe-area-inset-right,0px));bottom:calc(var(--pksc-keyboard,0px) + var(--pksc-anchor));left:auto;
 box-sizing:border-box;width:360px;max-width:calc(100% - 24px - env(safe-area-inset-left,0px) - env(safe-area-inset-right,0px));height:460px;
 max-height:calc(var(--pksc-screen) - var(--pksc-top) - var(--pksc-anchor));min-height:0;margin:0;
 background:#fff;border-radius:14px;box-shadow:0 12px 40px rgba(0,0,0,.28);z-index:99999;display:none;
 flex-direction:column;overflow:hidden;font:14px/1.4 -apple-system,Segoe UI,Roboto,sans-serif;color:#222}
body.admin-bar #pkscP{--pksc-top:calc(12px + max(var(--wp-admin--admin-bar--height,32px),env(safe-area-inset-top,0px)))}
#pkscP.on{display:flex}
#pkscP .hd{flex:0 0 auto;background:var(--pksc-h);color:#fff;padding:4px 6px 4px 14px;display:flex;align-items:center;gap:8px;justify-content:space-between}
#pkscP .hd b{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:15px}
#pkscP .hd .pksc-close{position:static;display:inline-flex;align-items:center;justify-content:center;flex:0 0 44px;box-sizing:border-box;width:44px;height:44px;margin:0;padding:0;color:#172522;background:#fff;border:1px solid #62716e;border-radius:50%;opacity:1;cursor:pointer}
#pkscP .pksc-close svg{display:block;width:20px;height:20px;pointer-events:none}
#pkscP .pksc-close:focus-visible{outline:2px solid #fff;outline-offset:1px}
#pkscP .cd{display:flex;gap:8px;align-items:center;padding:8px 12px;background:#fff7ed;font-size:12px;border-bottom:1px solid #fde2c8}#pkscP .cd img{width:36px;height:36px;object-fit:cover;border-radius:6px}
#pkscP .ms{flex:1;overflow:auto;padding:12px;background:#f5f5f4}#pkscP .m{max-width:82%;margin:5px 0;padding:8px 11px;border-radius:12px;background:#fff;white-space:pre-wrap;word-wrap:break-word}#pkscP .m.me{margin-left:auto;background:var(--pksc-c);color:#fff}#pkscP .m small{display:block;font-size:10px;opacity:.7;margin-top:2px}#pkscP .k{text-align:center;font-size:11px;color:#777;margin:8px 0}
#pkscP .ct{display:flex;gap:6px;padding:8px 10px 0}#pkscP .ct input{flex:1;min-width:0;border:1px solid #ddd;border-radius:8px;padding:7px;font-size:13px}
#pkscP .ft{display:flex;gap:6px;padding:10px;border-top:1px solid #eee}#pkscP textarea{flex:1;border:1px solid #ddd;border-radius:10px;padding:8px;resize:none;height:42px;font:inherit}#pkscP .ft button{background:var(--pksc-c);color:#fff;border:0;border-radius:10px;padding:0 14px;cursor:pointer;font-weight:600}
#pkscP .by{text-align:center;font-size:10px;color:#999;padding:0 0 6px}#pkscP .by a{color:#999}
.pksc-ask{margin-top:10px}#pkscB.l,#pkscP.l{right:auto;left:18px}
#pkscH{position:fixed;right:30px;bottom:calc(clamp(env(safe-area-inset-bottom,0px),var(--pksc-b),calc(100vh - 108px)) + 62px);z-index:99998;background:#111;color:#fff;border-radius:6px;font-size:12px;padding:1px 7px;cursor:ns-resize;user-select:none;opacity:.55}#pkscH:hover{opacity:1}#pkscH.l{right:auto;left:30px}#pkscH .s{position:absolute;bottom:22px;right:0;white-space:nowrap;background:#16a34a;padding:2px 6px;border-radius:4px;display:none}
#pkscP.l{left:max(12px,env(safe-area-inset-left,0px));right:auto}
#pkscP .ms{min-height:0;overscroll-behavior:contain}
#pkscP .cd,#pkscP .ct,#pkscP .ft,#pkscP .by{flex-shrink:0}
#pkscP .ft textarea{min-width:0;box-sizing:border-box}
@supports(height:100dvh){#pkscP{--pksc-screen:var(--pksc-visible-height,100dvh)}}
@media(max-width:600px),(max-height:450px){#pkscP{--pksc-anchor:var(--pksc-gap);height:min(460px,76vh);height:min(460px,calc(var(--pksc-screen) * .76))}}
@media(pointer:coarse){#pkscP textarea,#pkscP .ct input{font-size:16px}}';
	}
	static function js() {
		return <<<'JS'
(function(){var F=window.pkscF,T=F.t,V,open=false,P,B,ms,tx,opener,customerNonce='',nonceRequest,sending=false;
try{V=localStorage.getItem('pksc_v');if(!/^[a-f0-9]{32}$/.test(V||'')){V=Array.from(crypto.getRandomValues(new Uint8Array(16))).map(function(b){return('0'+b.toString(16)).slice(-2);}).join('');localStorage.setItem('pksc_v',V);}}catch(e){V='';}
function request(action,data,nonce){
 var body=new FormData();body.append('action',action);body.append('v',V);
 if(nonce){body.append('n',nonce);body.append('ctx',F.ctx);}
 Object.keys(data).forEach(function(key){body.append(key,data[key]);});
 return fetch(F.ajax,{method:'POST',credentials:'same-origin',body:body}).then(function(response){return response.json();});
}
function getNonce(){
 if(customerNonce)return Promise.resolve(customerNonce);
 if(!nonceRequest){
  nonceRequest=request('pksc_c_nonce',{}).then(function(result){
   if(!result.success||typeof result.data!=='string')throw new Error(typeof result.data==='string'?result.data:T.err);
   customerNonce=result.data;return customerNonce;
  }).finally(function(){nonceRequest=null;});
 }
 return nonceRequest;
}
function post(action,data,retried){
 return getNonce().then(function(nonce){
  return request(action,data,nonce).then(function(result){
   if(!retried&&!result.success&&result.data&&result.data.code==='pksc_nonce'){
    if(customerNonce===nonce)customerNonce='';
    return post(action,data,true);
   }
   return result;
  });
 });
}
function e(s){var d=document.createElement('div');d.textContent=s==null?'':String(s);return d.innerHTML.replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
function build(){if(P)return;P=document.createElement('div');P.id='pkscP';if(F.side==='l')P.classList.add('l');
P.innerHTML='<div class="hd"><b>'+e(F.brand)+'</b><button type="button" class="pksc-close"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div><div class="cd" style="display:none"></div><div class="ms"></div>'+(F.ask?'<div class="ct"><input class="nm" placeholder="'+e(T.name)+'"><input class="em" type="email" placeholder="'+e(T.email)+'"></div>':'')+'<div class="ft"><textarea placeholder="'+e(T.ph)+'"></textarea><button>'+e(T.send)+'</button></div>'+(F.credit?'<div class="by">'+e(T.by)+' <a href="https://plugkind.com/" target="_blank" rel="noopener">'+e(F.credit)+'</a></div>':'');
document.body.appendChild(P);ms=P.querySelector('.ms');tx=P.querySelector('textarea');
var closeButton=P.querySelector('.pksc-close');closeButton.setAttribute('aria-label',T.close);closeButton.title=T.close;
closeButton.onclick=function(){toggle(false);};P.querySelector('.ft button').onclick=send;
P.setAttribute('role','dialog');P.setAttribute('aria-label',F.brand||T.chat);
tx.onkeydown=function(ev){if(ev.key==='Enter'&&!ev.shiftKey){ev.preventDefault();send();}};}
function paint(d){var l=d.list||[],h='<div class="m">'+e(F.hello)+'</div>';
h+=l.map(function(m){return(m.k?'<div class="k">— '+e(m.k)+' —</div>':'')+'<div class="m'+(m.mine?' me':'')+'">'+e(m.x)+'<small>'+(m.ai?'🤖 '+e(T.ai)+' · ':'')+e(m.tm)+(m.mine?' · '+(m.read?'✓✓ '+e(T.read):'✓ '+e(T.sent)):'')+'</small></div>';}).join('');
ms.innerHTML=h;ms.scrollTop=ms.scrollHeight;var c=d.card,cd=P.querySelector('.cd');
if(c){cd.style.display='flex';cd.innerHTML=(c.img?'<img src="'+e(c.img)+'" alt="">':'')+'<span>'+e(T.about)+'<br><b>'+e(c.title)+'</b></span>';}else cd.style.display='none';
if(d.named){var ct=P.querySelector('.ct');if(ct)ct.style.display='none';}}
function load(peek){return post('pksc_c_load',{peek:peek?1:0}).then(function(r){if(!r.success)return;var d=r.data;
if(peek){badge(d.unread);return;}badge(0);build();paint(d);}).catch(function(){});}
function badge(n){if(!B)return;var s=B.querySelector('.n');s.textContent=n;s.style.display=n?'block':'none';}
function fitViewport(){
 var v=window.visualViewport;if(!v||!P||!open)return;
 P.style.setProperty('--pksc-visible-height',v.height+'px');
 P.style.setProperty('--pksc-keyboard',Math.max(0,window.innerHeight-v.height-v.offsetTop)+'px');
}
function toggle(on,trigger){
 if(open===on)return;
 open=on;build();P.classList.toggle('on',on);if(B)B.setAttribute('aria-expanded',String(on));
 if(on){
  opener=trigger||document.activeElement;fitViewport();load(false);
  var focusTarget=window.matchMedia('(pointer:coarse), (max-width:600px)').matches?P.querySelector('.pksc-close'):tx;
  focusTarget.focus({preventScroll:true});
 }else if(opener&&opener!==document.body&&opener.isConnected){opener.focus({preventScroll:true});}
 else if(B){B.focus({preventScroll:true});}
}
function send(){
 var message=tx.value.trim();if(!message||sending)return;
 var data={x:message,page:location.href},name=P.querySelector('.nm'),email=P.querySelector('.em');
 if(name&&name.value)data.name=name.value;
 if(email&&email.value)data.email=email.value;
 var button=P.querySelector('.ft button');
 sending=true;button.disabled=true;tx.value='';
 post('pksc_c_send',data).then(function(result){
  if(!result.success)throw new Error(typeof result.data==='string'?result.data:T.err);
  paint(result.data);
 }).catch(function(error){
  tx.value=message+(tx.value?'\n'+tx.value:'');alert(error.message||T.err);
 }).finally(function(){sending=false;button.disabled=false;});
}
function handle(){var H=document.createElement('div'),R=document.documentElement;H.id='pkscH';H.title=T.drag;H.innerHTML='↕<span class="s">'+e(T.saved)+'</span>';if(F.side==='l')H.classList.add('l');document.body.appendChild(H);
var cur=function(){return parseInt(getComputedStyle(R).getPropertyValue('--pksc-b'),10)||0;},y0=0,b0=0,on=false,mv=false;
function save(d){var b=new FormData();b.append('action','pksc_pos');b.append('n',F.drag);for(var k in d)b.append(k,d[k]);fetch(F.ajax,{method:'POST',credentials:'same-origin',body:b}).then(function(r){return r.json();}).then(function(j){if(j&&j.success){var s=H.querySelector('.s');s.style.display='block';setTimeout(function(){s.style.display='none';},1400);}});}
function st(y){on=true;mv=false;y0=y;b0=cur();}function go(y){if(!on)return;var n=Math.max(0,Math.min(window.innerHeight-90,b0+(y0-y)));if(Math.abs(y0-y)>3)mv=true;R.style.setProperty('--pksc-b',n+'px');}function end(){if(!on)return;on=false;if(mv)save({bottom:cur()});}
H.addEventListener('mousedown',function(ev){ev.preventDefault();st(ev.clientY);});document.addEventListener('mousemove',function(ev){go(ev.clientY);});document.addEventListener('mouseup',end);
H.addEventListener('touchstart',function(ev){st(ev.touches[0].clientY);},{passive:true});document.addEventListener('touchmove',function(ev){if(on){ev.preventDefault();go(ev.touches[0].clientY);}},{passive:false});document.addEventListener('touchend',end);
H.addEventListener('dblclick',function(){var l=!B.classList.contains('l');[B,H,P].forEach(function(x){if(x)x.classList.toggle('l',l);});F.side=l?'l':'r';save({side:l?'left':'right'});});}
function init(){if(F.bubble){B=document.createElement('button');B.id='pkscB';B.type='button';B.setAttribute('aria-label',T.chat);B.setAttribute('aria-controls','pkscP');B.setAttribute('aria-expanded','false');B.innerHTML='💬<span class="n"></span>';if(F.side==='l')B.classList.add('l');B.onclick=function(){toggle(!open,B);};document.body.appendChild(B);if(F.drag)handle();}
if(window.visualViewport){window.visualViewport.addEventListener('resize',fitViewport);window.visualViewport.addEventListener('scroll',fitViewport);}
document.addEventListener('keydown',function(ev){if(open&&ev.key==='Escape'&&!ev.defaultPrevented){ev.preventDefault();toggle(false);}});
document.addEventListener('click',function(ev){var t=ev.target.closest('[data-pksc-open]');if(t){ev.preventDefault();toggle(true,t);return;}
});
if(/[?&]pksc=open/.test(location.search))toggle(true);
load(true);(function tick(){setTimeout(function(){if(!document.hidden)(open?load(false):load(true));tick();},open?8000:20000);})();}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
JS;
	}
}
PKSC_Front::boot();
