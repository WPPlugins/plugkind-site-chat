<?php
/**
 * Admin: inbox (list + thread) and settings.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

final class PKSC_Admin {
	static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_post_pksc_save', array( __CLASS__, 'save' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'bar' ), 90 );
	}
	static function cap() { return current_user_can( 'manage_options' ) ? 'manage_options' : 'manage_woocommerce'; }
	static function menu() {
		$n = PKSC::unread_total();
		$badge = $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '';
		add_menu_page( __( 'Site Chat', 'plugkind-site-chat' ), __( 'Site Chat', 'plugkind-site-chat' ) . $badge, self::cap(), 'pksc-inbox', array( __CLASS__, 'inbox' ), 'dashicons-format-chat', 56 );
		add_submenu_page( 'pksc-inbox', __( 'Inbox', 'plugkind-site-chat' ), __( 'Inbox', 'plugkind-site-chat' ), self::cap(), 'pksc-inbox', array( __CLASS__, 'inbox' ) );
		add_submenu_page( 'pksc-inbox', __( 'Settings', 'plugkind-site-chat' ), __( 'Settings', 'plugkind-site-chat' ), 'manage_options', 'pksc-settings', array( __CLASS__, 'settings' ) );
	}
	static function bar( $bar ) {
		if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) return;
		$n = PKSC::unread_total(); if ( ! $n ) return;
		$bar->add_node( array( 'id' => 'pksc', 'title' => '💬 ' . (int) $n, 'href' => admin_url( 'admin.php?page=pksc-inbox' ) ) );
	}

	/* ================= inbox ================= */
	static function inbox() {
		wp_register_style( 'pksc-admin', false, array(), PKSC_VER );
		wp_enqueue_style( 'pksc-admin' );
		wp_add_inline_style( 'pksc-admin', self::css() );
		wp_register_script( 'pksc-admin', false, array(), PKSC_VER, true );
		wp_enqueue_script( 'pksc-admin' );
		$cfg = array(
			'ajax' => admin_url( 'admin-ajax.php' ), 'n' => wp_create_nonce( 'pksc_admin' ),
			'open' => isset( $_GET['chat'] ) ? absint( $_GET['chat'] ) : 0, // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'replies' => array_values( (array) apply_filters( 'pksc_saved_replies', array() ) ),
			't' => array(
				'empty' => __( 'No conversations yet.', 'plugkind-site-chat' ), 'pick' => __( 'Choose a conversation on the left.', 'plugkind-site-chat' ),
				'send' => __( 'Send', 'plugkind-site-chat' ), 'ph' => __( 'Write a reply…', 'plugkind-site-chat' ), 'close' => __( 'Mark done', 'plugkind-site-chat' ),
				'reopen' => __( 'Reopen', 'plugkind-site-chat' ), 'del' => __( 'Delete', 'plugkind-site-chat' ), 'delq' => __( 'Delete this message?', 'plugkind-site-chat' ),
				'read' => __( 'Read', 'plugkind-site-chat' ), 'ai' => __( 'AI', 'plugkind-site-chat' ), 'page' => __( 'Page', 'plugkind-site-chat' ), 'replies' => __( 'Saved replies', 'plugkind-site-chat' ),
			),
		);
		wp_add_inline_script( 'pksc-admin', 'window.pkscA=' . wp_json_encode( $cfg ) . ';' . self::js() );
		?>
		<div class="wrap pksc-wrap">
			<h1><?php esc_html_e( 'Site Chat', 'plugkind-site-chat' ); ?></h1>
			<div class="pksc-box">
				<div class="pksc-side">
					<div class="pksc-tabs"><button data-f="open" class="on"><?php esc_html_e( 'Waiting', 'plugkind-site-chat' ); ?></button><button data-f="closed"><?php esc_html_e( 'Answered', 'plugkind-site-chat' ); ?></button><button data-f="all"><?php esc_html_e( 'All', 'plugkind-site-chat' ); ?></button></div>
					<div id="pkscList"></div>
				</div>
				<div class="pksc-main" id="pkscMain"></div>
			</div>
		</div>
		<?php
	}
	static function css() {
		return '.pksc-box{display:flex;gap:0;background:#fff;border:1px solid #dcdcde;border-radius:10px;overflow:hidden;height:calc(100vh - 200px);min-height:480px}
.pksc-side{width:330px;border-right:1px solid #eee;display:flex;flex-direction:column}.pksc-tabs{display:flex;border-bottom:1px solid #eee}.pksc-tabs button{flex:1;background:none;border:0;padding:10px;cursor:pointer;font-weight:600;color:#666}.pksc-tabs button.on{color:#c2410c;box-shadow:inset 0 -2px #c2410c}
#pkscList{overflow:auto;flex:1}.pksc-it{padding:10px 12px;border-bottom:1px solid #f2f2f2;cursor:pointer}.pksc-it:hover,.pksc-it.on{background:#fff7ed}.pksc-it b{display:flex;justify-content:space-between}.pksc-it small{color:#888;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.pksc-un{background:#dc2626;color:#fff;border-radius:9px;padding:0 6px;font-size:11px}
.pksc-main{flex:1;display:flex;flex-direction:column}.pksc-hd{padding:10px 14px;border-bottom:1px solid #eee;display:flex;gap:10px;align-items:center;flex-wrap:wrap}.pksc-hd .grow{flex:1}.pksc-card{display:flex;gap:8px;align-items:center;font-size:12px}.pksc-card img{width:38px;height:38px;object-fit:cover;border-radius:6px}
.pksc-ms{flex:1;overflow:auto;padding:14px;background:#f6f7f7}.pksc-m{max-width:70%;margin:6px 0;padding:8px 11px;border-radius:12px;background:#fff;white-space:pre-wrap;word-wrap:break-word;position:relative}.pksc-m.me{margin-left:auto;background:#ffedd5}.pksc-m small{display:block;font-size:10px;color:#888;margin-top:3px}.pksc-k{text-align:center;font-size:11px;color:#666;margin:10px 0}.pksc-m .x{position:absolute;top:2px;right:6px;cursor:pointer;color:#bbb;display:none}.pksc-m.me:hover .x{display:block}
.pksc-f{display:flex;gap:8px;padding:10px;border-top:1px solid #eee}.pksc-f textarea{flex:1;min-height:52px}.pksc-empty{margin:auto;color:#888}.pksc-rep{max-width:180px}
@media(max-width:782px){.pksc-box{flex-direction:column;height:auto}.pksc-side{width:auto;max-height:260px}.pksc-ms{min-height:320px}}';
	}
	static function js() {
		return <<<'JS'
(function(){var A=window.pkscA,T=A.t,cur=A.open||0,f='open',L=document.getElementById('pkscList'),M=document.getElementById('pkscMain');
function post(a,d){var b=new FormData();b.append('action',a);b.append('n',A.n);for(var k in d)b.append(k,d[k]);return fetch(A.ajax,{method:'POST',credentials:'same-origin',body:b}).then(function(r){return r.json()});}
function e(s){var d=document.createElement('div');d.textContent=s==null?'':String(s);return d.innerHTML.replace(/"/g,'&quot;').replace(/'/g,'&#39;');}
function list(){post('pksc_a_list',{f:f}).then(function(r){if(!r.success)return;if(!r.data.length){L.innerHTML='<p style="padding:14px;color:#888">'+e(T.empty)+'</p>';return;}
L.innerHTML=r.data.map(function(c){return '<div class="pksc-it'+(c.id==cur?' on':'')+'" data-id="'+c.id+'"><b><span>'+e(c.who)+'</span>'+(c.un?'<span class="pksc-un">'+c.un+'</span>':'<small>'+e(c.tm)+'</small>')+'</b><small>'+e(c.ctx)+'</small><small>'+e(c.last)+'</small></div>';}).join('');});}
function msgs(l){return l.map(function(m){return (m.k?'<div class="pksc-k">— '+e(m.k)+' —</div>':'')+'<div class="pksc-m'+(m.mine?' me':'')+'">'+(m.mine?'<span class="x" data-i="'+m.i+'" title="'+e(T.del)+'">×</span>':'')+e(m.x)+'<small>'+(m.ai?'🤖 '+e(T.ai)+' · ':'')+e(m.tm)+(m.mine&&m.read?' · ✓✓ '+e(T.read):'')+'</small></div>';}).join('');}
function paint(d){var ms=document.getElementById('pkscMs');ms.innerHTML=msgs(d.list);ms.scrollTop=ms.scrollHeight;}
function open(id){cur=id;list();post('pksc_a_load',{id:id}).then(function(r){if(!r.success)return;var d=r.data,c=d.card;
var rep=A.replies.length?'<select class="pksc-rep"><option value="">'+e(T.replies)+'</option>'+A.replies.map(function(x,i){return '<option value="'+i+'">'+e(x.t)+'</option>';}).join('')+'</select>':'';
M.innerHTML='<div class="pksc-hd"><div class="grow"><b>'+e(d.who)+'</b> '+(d.email?'· <a href="mailto:'+e(d.email)+'">'+e(d.email)+'</a>':'')+'<br><small>'+e(d.ctx)+(d.page?' · <a target="_blank" rel="noopener" href="'+e(d.page)+'">'+e(T.page)+'</a>':'')+'</small></div>'+(c?'<a class="pksc-card" target="_blank" href="'+e(c.admin||c.url)+'">'+(c.img?'<img src="'+e(c.img)+'">':'')+'<span>'+e(c.title)+'<br><small>'+e(c.sub)+'</small></span></a>':'')+'<button class="button" id="pkscCl">'+e(d.open?T.close:T.reopen)+'</button></div><div class="pksc-ms" id="pkscMs"></div><div class="pksc-f">'+rep+'<textarea id="pkscX" placeholder="'+e(T.ph)+'"></textarea><button class="button button-primary" id="pkscS">'+e(T.send)+'</button></div>';
paint(d);var x=document.getElementById('pkscX');
document.getElementById('pkscS').onclick=send;x.onkeydown=function(ev){if(ev.key==='Enter'&&(ev.ctrlKey||ev.metaKey))send();};
var rs=M.querySelector('.pksc-rep');if(rs)rs.onchange=function(){if(this.value!==''){x.value=(x.value?x.value+'\n':'')+A.replies[this.value].x;this.value='';x.focus();}};
document.getElementById('pkscCl').onclick=function(){post('pksc_a_close',{id:id,open:d.open?0:1}).then(function(){open(id);});};
document.getElementById('pkscMs').onclick=function(ev){var t=ev.target;if(t.classList.contains('x')&&confirm(T.delq))post('pksc_a_del',{id:id,i:t.dataset.i}).then(function(r){if(r.success)paint(r.data);});};});}
function send(){var x=document.getElementById('pkscX'),v=x.value.trim();if(!v)return;x.value='';post('pksc_a_send',{id:cur,x:v}).then(function(r){if(r.success)open(cur);else alert(r.data);});}
L.onclick=function(ev){var it=ev.target.closest('.pksc-it');if(it)open(it.dataset.id);};
document.querySelectorAll('.pksc-tabs button').forEach(function(b){b.onclick=function(){document.querySelectorAll('.pksc-tabs button').forEach(function(o){o.classList.remove('on');});b.classList.add('on');f=b.dataset.f;list();};});
if(cur)open(cur);else{M.innerHTML='<p class="pksc-empty">'+e(T.pick)+'</p>';list();}
setInterval(function(){if(document.hidden)return;list();if(cur&&!document.getElementById('pkscX').value)post('pksc_a_load',{id:cur}).then(function(r){if(r.success)paint(r.data);});},15000);
})();
JS;
	}

	/* ================= settings ================= */
	static function fields() {
		$f = array(
			'look' => array( __( 'Look', 'plugkind-site-chat' ), array(
				'brand' => array( 'text', __( 'Name shown in the chat header', 'plugkind-site-chat' ) ),
				'color' => array( 'color', __( 'Accent colour', 'plugkind-site-chat' ) ),
				'head' => array( 'color', __( 'Header colour', 'plugkind-site-chat' ) ),
				'hello' => array( 'textarea', __( 'Welcome message', 'plugkind-site-chat' ) ),
				'side' => array( 'select', __( 'Bubble position', 'plugkind-site-chat' ), array( 'right' => __( 'Bottom right', 'plugkind-site-chat' ), 'left' => __( 'Bottom left', 'plugkind-site-chat' ) ) ),
				'drag' => array( 'check', __( 'Show me the ↕ move handle on the site (admins only)', 'plugkind-site-chat' ) ),
				'bottom' => array( 'number', __( 'Distance from bottom (px)', 'plugkind-site-chat' ), 'help' => __( 'Easiest way: open your site as admin and drag the ↕ handle above the chat bubble; double-click it to switch sides.', 'plugkind-site-chat' ) ),
			) ),
			'behave' => array( __( 'Behaviour', 'plugkind-site-chat' ), array(
				'bubble' => array( 'check', __( 'Show the chat bubble on every page', 'plugkind-site-chat' ) ),
				'mail_admin' => array( 'check', __( 'Email me when a visitor starts a new conversation', 'plugkind-site-chat' ) ),
				'admin_to' => array( 'email', __( 'Notification email address (leave empty for the site administrator)', 'plugkind-site-chat' ) ),
				'ask_contact' => array( 'check', __( 'Ask guests for an optional name and contact e-mail', 'plugkind-site-chat' ) ),
			) ),
		);
        return apply_filters( 'pksc_settings_fields', $f );
	}
	static function settings() {
		$o = PKSC::o();
		echo '<div class="wrap"><h1>' . esc_html__( 'Site Chat settings', 'plugkind-site-chat' ) . '</h1>';
		if ( isset( $_GET['saved'] ) ) echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Saved.', 'plugkind-site-chat' ) . '</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pksc_save">';
		wp_nonce_field( 'pksc_save' );
		foreach ( self::fields() as $sec ) {
			echo '<h2>' . esc_html( $sec[0] ) . '</h2><table class="form-table" role="presentation">';
			foreach ( $sec[1] as $k => $d ) {
				$v = $o[ $k ] ?? ''; $name = 'pksc[' . $k . ']';
				echo '<tr><th scope="row">' . esc_html( $d[1] ) . '</th><td>';
				switch ( $d[0] ) {
					case 'check': echo '<input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( ! empty( $v ), true, false ) . '>'; break;
					case 'textarea': echo '<textarea class="large-text" rows="3" name="' . esc_attr( $name ) . '"' . '>' . esc_textarea( $v ) . '</textarea>'; break;
					case 'select': echo '<select name="' . esc_attr( $name ) . '"' . '>'; foreach ( $d[2] as $ok => $ol ) echo '<option value="' . esc_attr( $ok ) . '"' . selected( $v, $ok, false ) . '>' . esc_html( $ol ) . '</option>'; echo '</select>'; break;
					case 'color': echo '<input type="color" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '"' . '>'; break;
					case 'number': echo '<input type="number" min="0" class="small-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '"' . '>'; break;
					case 'password': echo '<input type="password" autocomplete="off" class="regular-text" name="' . esc_attr( $name ) . '" value="" placeholder="' . esc_attr( $v ? '••••••••' : '' ) . '"' . '>'; break;
					case 'email': echo '<input type="email" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '">'; break;
					default: echo '<input type="text" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $v ) . '"' . '>';
				}
				if ( ! empty( $d['help'] ) ) echo '<p class="description">' . esc_html( $d['help'] ) . '</p>';
				echo '</td></tr>';
			}
			echo '</table>';
		}
		echo '<p><a class="button" href="' . esc_url( pksc_fs()->get_upgrade_url() ) . '">' . esc_html__( 'Explore Pro notifications and replies from the Plugkind Android app', 'plugkind-site-chat' ) . '</a></p>';
		submit_button();
		echo '</form></div>';
	}
	static function save() {
		if ( ! current_user_can( 'manage_options' ) ) wp_die( esc_html__( 'Not allowed.', 'plugkind-site-chat' ) );
		check_admin_referer( 'pksc_save' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only configured fields are read and each is sanitized by type below.
		$input = isset( $_POST['pksc'] ) && is_array( $_POST['pksc'] ) ? wp_unslash( $_POST['pksc'] ) : array();
		$old = get_option( 'pksc_opts', array() );
		$out = is_array( $old ) ? $old : array();
		$submitted = array();
		foreach ( self::fields() as $section ) {
			foreach ( $section[1] as $key => $field ) {
				$raw = $input[ $key ] ?? '';
				if ( ! is_string( $raw ) ) {
					continue;
				}
				$value = self::sanitize_setting( $raw, $field );
				if ( null === $value ) {
					continue;
				}
				if ( isset( $input[ $key ] ) ) {
					$submitted[ $key ] = $value;
				}
				if ( 'password' !== $field[0] || '' !== $value ) {
					$out[ $key ] = $value;
				}
			}
		}
		$out = apply_filters( 'pksc_settings_save', $out, $submitted );
		update_option( 'pksc_opts', $out, false );
		wp_safe_redirect( admin_url( 'admin.php?page=pksc-settings&saved=1' ) ); exit;
	}

	private static function sanitize_setting( $value, $field ) {
		switch ( $field[0] ) {
			case 'check':
				return empty( $value ) ? 0 : 1;
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'color':
				return sanitize_hex_color( $value ) ?: null;
			case 'number':
				return absint( $value );
			case 'select':
				return array_key_exists( $value, $field[2] ) ? $value : key( $field[2] );
			case 'email':
				$value = trim( $value );
				return '' === $value || is_email( $value ) ? sanitize_email( $value ) : null;
			default:
				return sanitize_text_field( $value );
		}
	}
}
PKSC_Admin::boot();

