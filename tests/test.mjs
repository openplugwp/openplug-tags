// OPTags: what is saved, what is printed, and in a real browser what starts, when, and what each service is told.
import { mkdirSync, writeFileSync } from 'node:fs';
import { open } from './browser.mjs';
import { Browser, check, finish, form, path, php as run, settingsPages, suite, uninstall, url, wp } from './lib.mjs';
const PAGE = '/wp-admin/admin.php?page=openplug-tags';
const POST = '/wp-admin/admin-post.php';
const b64 = (value) => `json_decode(base64_decode('${Buffer.from(JSON.stringify(value)).toString('base64')}'),true)`;
const php = (code) => run(`\\OpenPlug\\Tags\\load_admin();$T='\\OpenPlug\\Tags'.chr(92);wp_set_current_user(1);$say=function($r){return is_wp_error($r)?'NO: '.$r->get_error_message():$r;};${code}`);
const save = (tag, key = '') => php(`return $say(call_user_func($T.'save_tag',${b64(tag)},'${key}'));`);
const settings = (values) => php(`update_option('openplug_tags',array_merge(array('consent'=>'banner','team'=>1,'events'=>array('form','contact','shop'),'_setup'=>'done'),${b64(values)}));return 1;`);
const empty = () => php(`delete_option('openplug_tags_list');return 1;`);
const guest = new Browser();
const admin = new Browser();
await admin.login();
settings({});
await settingsPages(admin, PAGE, 'openplug_tags');
await suite(admin, 'openplug-tags');
settings({});

// What is right and what is not.
const right = {
  ga4: { id: 'G-ABC123DEF4' }, gtm: { id: 'GTM-ABC1234' }, ads: { id: 'AW-123456789', form: 'AbC_dEf-1', contact: '', purchase: 'AW-123456789/ordEr12' }, meta: { id: '123456789012345' }, tiktok: { id: 'C1ABCDEFGHIJ2KLMNOP3' },
  linkedin: { id: '1234567', form: '7654321', contact: '', purchase: '' }, pinterest: { id: '2612345678901' }, bing: { id: '12345678' }, clarity: { id: 'abcd1234ef' }, hotjar: { id: '1234567' }, matomo: { url: 'https://stats.example.com/', id: '3' },
  x: { id: 'o1abc', form: 'tw-o1abc-form1', contact: '', purchase: 'tw-o1abc-order' }, snapchat: { id: '12345678-90ab-cdef-1234-567890abcdef' }, reddit: { id: 'a2_abc123def456' }, plausible: { id: 'pa-AbCdEfGhIjKlMnOpQrStU' }, fathom: { id: 'ABCDEFGH' }, umami: { id: '12345678-90ab-cdef-1234-567890abcdef' },
  hubspot: { id: 'js-eu1.hs-scripts.com/12345678' }, klaviyo: { id: 'AbC123' }, tawk: { id: '0123456789abcdef01234567/1abcdefgh' }, crisp: { id: '12345678-90ab-cdef-1234-567890abcdef' }, tidio: { id: 'abcdefgh12345678abcdefgh12345678' },
};
const keys = {};
for (const [type, values] of Object.entries(right)) keys[type] = save({ type, values });
check('every service is saved', Object.values(keys).every((k) => /^t\w{8}$/.test(k)), JSON.stringify(keys));
check('a label pasted with its ID', php(`return call_user_func($T.'tags')['${keys.ads}']['values'];`).purchase === 'ordEr12');
check('twice is refused', /already here/.test(save({ type: 'ga4', values: right.ga4 })));
const wrong = [['ga4', { id: 'UA-123-1' }], ['ga4', { id: 'G-ABC"><script>' }], ['meta', { id: "1');alert(1)//" }], ['matomo', { url: 'http://stats.example.com/', id: '1' }], ['matomo', { url: 'javascript:alert(1)//', id: '1' }], ['nothing', {}], ['ads', { id: 'AW-123456789', form: 'a b' }], ['code', { code: '<script>x()</script>' }], ['hubspot', { id: 'evil.example.com/1' }], ['tawk', { id: '../x' }], ['klaviyo', { id: 'a/../b' }]];
for (const [type, values] of wrong) check(`refused: ${type} ${Object.values(values)[0] ?? ''}`, /^NO: .*(?:saved)/s.test(save({ type, values })), save({ type, values }));
const codes = {
  ga4: `<script async src="https://www.googletagmanager.com/gtag/js?id=G-PASTED1234"></script><script>gtag('config', 'G-PASTED1234');</script>`,
  gtm: `<script>(function(w,d,s,l,i){})(window,document,'script','dataLayer','GTM-PASTE12');</script>`,
  meta: `<script>!function(f,b){}(window);fbq('init', '999999999999999');fbq('track', 'PageView');</script>`,
  tiktok: `<script>ttq.load('C9ZZZZZZZZZZZZZZZZZZ');ttq.page();</script>`,
  linkedin: `<script>_linkedin_partner_id = "9999999";</script>`,
  pinterest: `<script>pintrk('load', '2699999999999', {em: ''});pintrk('page');</script>`,
  bing: `<script>(function(w,d,t,r,u){var o={ti:"99999999", enableAutoSpaTracking: true};})(window)</script>`,
  clarity: `<script>(function(c,l,a,r,i,t,y){})(window, document, "clarity", "script", "zzzz9999zz");</script>`,
  hotjar: `<script>(function(h,o){h._hjSettings={hjid:9999999,hjsv:6};})(window)</script>`,
  matomo: `<script>var u="//stats.example.org/";_paq.push(['setSiteId', '9']);</script>`,
  x: `<script>!function(e,t,n,s,u,a){}(window,document,'script');twq('config','o9xyz');</script>`,
  snapchat: `<script>(function(e,t,n){})(window,document,'https://sc-static.net/scevent.min.js');snaptr('init', '99999999-90ab-cdef-1234-567890abcdef', {});snaptr('track', 'PAGE_VIEW');</script>`,
  reddit: `<script>!function(w,d){}(window,document);rdt('init','a2_pasted123');rdt('track', 'PageVisit');</script>`,
  plausible: `<script async src="https://plausible.io/js/pa-PastedPastedPastedPas.js"></script><script>window.plausible=window.plausible||function(){};plausible.init()</script>`,
  fathom: `<script src="https://cdn.usefathom.com/script.js" data-site="ZZZZZZZZ" defer></script>`,
  umami: `<script defer src="https://cloud.umami.is/script.js" data-website-id="99999999-90ab-cdef-1234-567890abcdef"></script>`,
  hubspot: `<script type="text/javascript" id="hs-script-loader" async defer src="//js.hs-scripts.com/99999.js"></script>`,
  klaviyo: `<script async type="text/javascript" src="https://static.klaviyo.com/onsite/js/ZzZ999/klaviyo.js?company_id=ZzZ999"></script>`,
  tawk: `<script>var Tawk_API=Tawk_API||{}, Tawk_LoadStart=new Date();(function(){s1.src='https://embed.tawk.to/99999999abcdef0123456789/default';})();</script>`,
  crisp: `<script>window.$crisp=[];window.CRISP_WEBSITE_ID="99999999-90ab-cdef-1234-567890abcdef";</script>`,
  tidio: `<script src="//code.tidio.co/zzzzzzzz12345678abcdefgh12345678.js" async></script>`,
};
const known = php(`return array_map($T.'recognize',${b64(codes)});`);
for (const type of Object.keys(codes)) check(`a pasted code is recognized: ${type}`, Object.keys(known[type]).join() === type, JSON.stringify(known[type]));
check('all of them can be added', Object.entries(known).every(([type, values]) => /^t/.test(save({ type, values: values[type] }))));
empty();

// Pages.
const post = php(`return array(get_permalink(wp_insert_post(array('post_type'=>'page','post_title'=>'Caffè più','post_status'=>'publish','post_content'=>'<a id="tel" href="tel:+390000">t</a><a id="wa" href="https://wa.me/39000">w</a><a id="mail" href="mailto:a@b.test">m</a><a id="link" href="#x">l</a>'))),get_permalink(wp_insert_post(array('post_type'=>'page','post_title'=>'Other','post_status'=>'publish'))));`);
const printed = async (where, who = guest) => { const found = (await who.open(where)).text.match(/id="openplug-tags">(.*?)<\/script>/s); return found ? JSON.parse(found[1]).tags.map((t) => t.type) : []; };
const only = save({ type: 'ga4', values: right.ga4, pages: 'only', paths: ['/caffe-piu/'] });
save({ type: 'meta', values: right.meta, pages: 'except', paths: ['https://other.test/caffe*?x=1'] });
check('only on some pages, or everywhere but some', (await printed(post[0])).join() === 'ga4' && (await printed(post[1])).join() === 'meta' && (await printed('/')).join() === 'meta', JSON.stringify([await printed(post[0]), await printed(post[1])]));
check('an address with a question mark', (await printed(`${post[0]}?a=1`)).join() === 'ga4');
check('some pages, but which?', /at least one page/.test(save({ type: 'hotjar', values: right.hotjar, pages: 'only', paths: [] })));
check('who works on the site is not counted', (await printed('/', admin)).length === 0);
settings({ team: 0 });
check('unless wanted', (await printed('/', admin)).length === 1);
settings({});
php(`return call_user_func($T.'switch_tag','${only}',false);`);
check('turned off', (await printed(post[0])).length === 0);
empty();
check('without tags nothing is loaded', !(await guest.open('/')).text.includes('openplug-tags'));

// From the pages.
let html = (await admin.open(PAGE)).text;
const pasted = await admin.follow(await admin.post(POST, form(html, 'openplug_tags_paste').map(([k, v]) => [k, k === 'code' ? codes.meta : v])));
check('a code pasted opens its service, with the ID', pasted.text.includes('value="999999999999999"') && /It is Meta Pixel/.test(pasted.text));
const added = await admin.follow(await admin.post(POST, form(pasted.text, 'openplug_tags_save')));
check('and is added', /Added\./.test(added.text) && php(`return array_column(call_user_func($T.'tags'),'type');`).join() === 'meta');
const evil = await admin.follow(await admin.post(POST, form((await admin.open(`${PAGE}&tag=new-hotjar`)).text, 'openplug_tags_save').map(([k, v]) => [k, k === 'name' ? '"><img src=x onerror=alert(1)>' : k === 'values[id]' ? '1234567' : v])));
check('names are shown as text', !/<img src=x/.test(evil.text + (await admin.open(PAGE)).text) && php(`return count(call_user_func($T.'tags'));`) === 2);
const unknown = await admin.follow(await admin.post(POST, form((await admin.open(PAGE)).text, 'openplug_tags_paste').map(([k, v]) => [k, k === 'code' ? '<script>chat()</script>' : v])));
check('a code of a service we do not know is not added', /nothing was added/.test(unknown.text) && php(`return count(call_user_func($T.'tags'));`) === 2);
check('nor from its own page', !(await admin.open(`${PAGE}&tag=new-code`)).text.includes('values[code]') && !/new-code/.test((await admin.open(PAGE)).text));
check('every service can be chosen', Object.keys(right).every((type) => new RegExp(`tag=new-${type}"`).test(evil.text)));
// Codes of before 1.1: they are in the database, and nobody can add one.
const old = (key, more) => php(`$t=call_user_func($T.'tags');$t['${key}']=${b64({ type: 'code', name: key, on: 1, purpose: 'preferences', place: 'head', pages: 'all', paths: [], ...more })};update_option('openplug_tags_list',$t);return 1;`);
empty();
old('chat', { values: { code: '</textarea><script>x()</script>' } });
let kept = (await admin.open(`${PAGE}&tag=chat`)).text;
check('a code of before: to copy, not to change', /readonly>&lt;\/textarea&gt;/.test(kept) && !/<\/textarea><script>x/.test(kept) && !kept.includes('openplug_tags_save') && kept.includes('openplug_tags_delete'));
check('and the page says that it will stop', /will stop with one of the next versions/.test((await admin.open(PAGE)).text));
check('it can not be changed', /^NO: .*only be turned off or deleted/.test(save({ type: 'hotjar', values: right.hotjar }, 'chat')) && /^NO:/.test(save({ type: 'code', values: { code: 'y' } }, 'chat')));
const off = php(`$r=call_user_func($T.'act_change',array('key'=>'chat','on'=>false));$n=call_user_func($T.'act_change',array('key'=>'chat','on'=>true,'name'=>'z'));return array($r['tag']['on'],is_wp_error($n));`);
check('an AI can turn it off, and nothing else', off[0] === 0 && off[1] === true, JSON.stringify(off));
for (const act of ['save', 'delete', 'switch', 'paste', 'import']) check(`${act} needs its key`, (await admin.post(POST, { action: `openplug_tags_${act}`, key: 'x' })).status === 403);
wp('user', 'create', 'opte', 'opte@example.test', '--role=editor', '--user_pass=opte');
const editor = new Browser();
await editor.login('opte', 'opte');
check('not for editors', (await editor.open(PAGE)).status === 403 && (await editor.post(POST, { action: 'openplug_tags_delete' })).status === 403);
check('a code of before is turned on only by who may write HTML', php(`wp_set_current_user(get_user_by('login','opte')->ID);return $say(call_user_func($T.'switch_tag','chat',true));`).startsWith('NO:'));
empty();

// From other plugins.
const came = php(`update_option('pys_facebook',array('pixel_id'=>array('111111111111111')));update_option('gtm4wp-options',array('gtm-code'=>'GTM-AAAA111,GTM-BBBB222'));update_option('ihaf_insert_header',"<script>unknown('1')</script>");update_option('ihaf_insert_footer',${b64(codes.hotjar)});
  $all=call_user_func($T.'importable');$n=$say(call_user_func($T.'import_tags',array_keys($all)));$t=call_user_func($T.'tags');foreach(array('pys_facebook','gtm4wp-options','ihaf_insert_header','ihaf_insert_footer') as $o)delete_option($o);return array($n,array_values(array_column($t,'type')),array_values(array_column($t,'on')),count(call_user_func($T.'importable')));`);
check('tags of other plugins come here', came[0] === 4 && came[1].sort().join() === 'gtm,gtm,hotjar,meta' && came[3] === 0, JSON.stringify(came));
const box = php(`$l=array('head'=>${b64(`<!-- Google --><script async src="https://www.googletagmanager.com/gtag/js?id=G-BOXED12345"></script>\n<script>gtag('config', 'G-BOXED12345');</script><script>_linkedin_partner_id = "9999999";</script><script>(function(l){s.src="https://snap.licdn.com/li.lms-analytics/insight.min.js"})(window.lintrk);</script><noscript><img src="https://px.ads.linkedin.com/collect/?pid=9999999"></noscript><meta name="google-site-verification" content="abc"><style>.a{b:c}</style><script>chat("it's");</script>`)});return call_user_func($T.'read_box',$l['head']);`);
check('a box with many codes: the services we know, each once', box.map((t) => t.type).join() === 'ga4,linkedin', JSON.stringify(box));
const typed = php(`update_option('ihaf_insert_footer',wp_slash(${b64(codes.meta)}));update_option('monsterinsights_site_profile',array('manual_v4'=>'G-BYHAND1234'));$r=array_column(array_column(call_user_func($T.'importable'),'tag'),'values');delete_option('ihaf_insert_footer');delete_option('monsterinsights_site_profile');return $r;`);
check('a code is read without the slashes it was kept with, and an ID written by hand comes too', typed.some((v) => v.id === '999999999999999') && typed.some((v) => v.id === 'G-BYHAND1234'), JSON.stringify(typed));
empty();
save({ type: 'ga4', values: right.ga4 });
const again = await admin.follow(await admin.post(POST, form((await admin.open(PAGE)).text, 'openplug_tags_paste').map(([k, v]) => [k, k === 'code' ? codes.ga4 + codes.meta : v])));
check('a code with two services, pasted again: the one that is not here yet', /It is Meta Pixel/.test(again.text));
empty();

// In the browser. Services are not reached: we look at what is asked and at what they would be told.
const page = await open();
if (page) {
  const banner = (code) => { mkdirSync(`${path}/wp-content/mu-plugins`, { recursive: true }); writeFileSync(`${path}/wp-content/mu-plugins/opt.php`, `<?php add_action('wp_head',function(){echo base64_decode('${Buffer.from(code).toString('base64')}');},1);`); };
  const hosts = { ga4: 'googletagmanager.com/gtag', gtm: 'googletagmanager.com/gtm', ads: 'googletagmanager.com/gtag', meta: 'connect.facebook.net', tiktok: 'analytics.tiktok.com', linkedin: 'snap.licdn.com', pinterest: 's.pinimg.com', bing: 'bat.bing.com', clarity: 'clarity.ms', hotjar: 'static.hotjar.com', matomo: 'stats.example.com', x: 'static.ads-twitter.com', snapchat: 'sc-static.net', reddit: 'redditstatic.com', plausible: 'plausible.io/js/pa-', fathom: 'cdn.usefathom.com', umami: 'cloud.umami.is', hubspot: 'js-eu1.hs-scripts.com/12345678.js', klaviyo: 'static.klaviyo.com/onsite/js/AbC123/', tawk: 'embed.tawk.to/0123456789abcdef01234567/1abcdefgh', crisp: 'client.crisp.chat', tidio: 'code.tidio.co/abcdefgh' };
  const asked = () => page.asked.filter((a) => Object.values(hosts).some((h) => a.includes(h)));
  for (const [type, values] of Object.entries(right)) save({ type, values });
  old('Mine', { place: 'footer', values: { code: '<script>window.mine=(window.mine||[]).concat(1)</script><i id="made"></i><script>window.mine.push(2)</script>' } });
  old('Library', { values: { code: '<script nomodule src="/old.js"></script><script src="/wp-includes/js/underscore.min.js"></script><script>window.library=typeof _</script>' } });
  save({ type: 'bing', values: { id: '87654321' } });
  old('Check', { purpose: 'none', values: { code: '<meta name="verify" content="1">' } });
  wp('eval', 'file_put_contents(WPMU_PLUGIN_DIR."/opt-jquery.php","<?php add_action(\'wp_enqueue_scripts\',function(){wp_enqueue_script(\'jquery\',\'\',array(),false,true);});");');
  banner('');
  await page.go(post[0]);
  check('no banner: nothing starts', asked().length === 0 && await page.run('window.mine===undefined') === true, asked());
  check('but what needs no consent is there', await page.run(`!!document.querySelector('head meta[name=verify]')`) === true);

  // The WP Consent API, which many banners speak.
  banner(`<script>window.said={};window.wp_has_consent=n=>!!window.said[n];</script>`);
  await page.go(post[0]);
  check('an API without a type is not a yes', asked().length === 0);
  banner(`<script>window.said={};window.wp_consent_type='optin';window.wp_has_consent=n=>!!window.said[n];</script>`);
  await page.go(post[0]);
  check('before the yes nothing leaves', asked().length === 0, asked());
  await page.run(`document.querySelector('#tel').click();window.said.statistics=1;document.dispatchEvent(new CustomEvent('wp_listen_for_consent_change'));1`);
  await page.run('new Promise(r=>setTimeout(r,400))');
  const half = Object.keys(hosts).filter((t) => asked().some((a) => a.includes(hosts[t])));
  check('yes to statistics: only those', half.filter((t) => t !== 'ads').join() === 'ga4,gtm,clarity,hotjar,matomo,plausible,fathom,umami', half.join());
  const layer = () => page.run(`JSON.stringify(dataLayer.map(e=>e.length===undefined?e:[...e]))`).then(JSON.parse);
  let google = await layer();
  check('Google is told what it may do, first', google[0][0] === 'consent' && google[0][2].ad_storage === 'denied' && google.findIndex((e) => e[0] === 'consent' && e[2].analytics_storage === 'granted') < google.findIndex((e) => e[0] === 'config'), JSON.stringify(google));
  check('what happened before the yes is told after it', google.some((e) => e[0] === 'event' && e[1] === 'contact' && e[2].method === 'phone' && e[2].send_to === right.ga4.id), JSON.stringify(google));
  check('never the number', !JSON.stringify(google).includes('390000'));
  await page.run(`window.said.marketing=window.said.preferences=1;document.dispatchEvent(new CustomEvent('wp_listen_for_consent_change'));document.dispatchEvent(new CustomEvent('wp_listen_for_consent_change'));1`);
  await page.run('new Promise(r=>setTimeout(r,400))');
  check('yes to all: all', Object.values(hosts).every((h) => asked().some((a) => a.includes(h))), asked());
  // The file of Microsoft is asked by its two tags: the browser may take it once for both.
  check('each only once', new Set(asked().filter((a) => !a.includes('bing'))).size === asked().filter((a) => !a.includes('bing')).length && asked().filter((a) => a.includes('gtag/js')).length === 1, asked());
  check('a code of before 1.1 runs once, in its order', await page.run('window.mine.join()') === '1,2' && await page.run(`!!document.querySelector('body #made')`) === true, await page.run('JSON.stringify(window.mine)'));
  check('a code that uses a file waits for it', await page.run('window.library') === 'function', await page.run('window.library'));
  check('two tags of Microsoft, each with its own list', await page.run('Array.isArray(uetq)&&Array.isArray(uetq_87654321)&&uetq!==uetq_87654321') === true);
  await page.run(`openplugTags.tell('form',{form:'quote'});openplugTags.tell('purchase',{id:'77',value:30,tax:5,shipping:3,currency:'EUR',items:[{id:'9',name:'Oil',category:'Food',price:15,quantity:2}]});1`);
  const told = JSON.parse(await page.run(`JSON.stringify({fbq:fbq.queue.map(e=>[...e]),ttq:ttq._i['${right.tiktok.id}'],lintrk:lintrk.q.map(e=>[...e]),pin:pintrk.queue,uet:uetq,paq:_paq,clarity:clarity.q.map(e=>[...e]),hj:hj.q.map(e=>[...e])})`));
  google = await layer();
  check('Google Ads: only what has a label, with its order', google.filter((e) => e[1] === 'conversion').map((e) => e[2].send_to).join() === 'AW-123456789/AbC_dEf-1,AW-123456789/ordEr12' && google.find((e) => e[2]?.send_to === 'AW-123456789/ordEr12')[2].transaction_id === '77');
  check('Meta', told.fbq.some((e) => e[2] === 'Lead') && told.fbq.some((e) => e[2] === 'Purchase' && e[3].value === 30 && e[3].currency === 'EUR' && e[4].eventID === 'order-77'), JSON.stringify(told.fbq));
  check('LinkedIn', told.lintrk.some((e) => e[1].conversion_id === 7654321) && told.lintrk.length === 1, JSON.stringify(told.lintrk));
  check('Matomo', told.paq.some((e) => e[0] === 'trackEcommerceOrder' && e[1] === '77' && e[2] === 30) && told.paq.findIndex((e) => e[0] === 'addEcommerceItem') < told.paq.findIndex((e) => e[0] === 'trackEcommerceOrder'), JSON.stringify(told.paq));
  const other = JSON.parse(await page.run(`JSON.stringify({twq:twq.queue.map(e=>[...e]),snap:snaptr.queue.map(e=>[...e]),rdt:rdt.callQueue.map(e=>[...e]),pl:plausible.q.map(e=>[...e])})`));
  check('X: only what has an event', other.twq.map((e) => e[1]).join() === 'o1abc,tw-o1abc-form1,tw-o1abc-order' && other.twq[2][2].value === 30 && other.twq[2][2].conversion_id === '77', JSON.stringify(other.twq));
  check('Snapchat', other.snap.some((e) => e[1] === 'SIGN_UP') && other.snap.some((e) => e[1] === 'PURCHASE' && e[2].price === 30 && e[2].currency === 'EUR' && e[2].transaction_id === '77' && e[2].item_ids[0] === '9' && e[2].number_items === 2), JSON.stringify(other.snap));
  check('Reddit', other.rdt.some((e) => e[1] === 'Lead') && other.rdt.some((e) => e[1] === 'Custom' && e[2].customEventName === 'Contact') && other.rdt.some((e) => e[1] === 'Purchase' && e[2].value === 30 && e[2].transactionId === '77'), JSON.stringify(other.rdt));
  check('Plausible', other.pl.some((e) => e[0] === 'Order' && e[1].revenue.amount === 30) && other.pl.some((e) => e[0] === 'Form sent'), JSON.stringify(other.pl));
  const late = JSON.parse(await page.run(`(()=>{const f=[],u=[];window.fathom={trackEvent:(...a)=>f.push(a)};window.umami={track:(...a)=>u.push(a)};['cdn.usefathom.com','cloud.umami.is'].forEach(h=>document.querySelector('script[src*="'+h+'"]').dispatchEvent(new Event('load')));return JSON.stringify([f,u,document.querySelector('script[src*=usefathom]').dataset.site,document.querySelector('script[src*="umami"]').dataset.websiteId,CRISP_WEBSITE_ID,!!Tawk_API])})()`));
  check('Fathom and Umami hear, once they are there, what happened before', late[0].map((e) => e[0]).join() === 'Contact,Form sent,Order' && late[0][2][1]._value === 3000 && late[1].map((e) => e[0]).join() === 'Contact,Form sent,Order' && late[1][2][1].revenue === 30, JSON.stringify(late));
  check('each with its ID', late[2] === right.fathom.id && late[3] === right.umami.id && late[4] === right.crisp.id && late[5] === true, JSON.stringify(late));
  if (process.env.SHOW) console.log(JSON.stringify(told, null, 1));
  check('TikTok, Pinterest, Microsoft, Clarity and Hotjar hear of the order', told.ttq.some((e) => e[0] === 'track' && e[1] === 'Purchase' && e[2]?.value === 30) && told.pin.some((e) => e[1] === 'checkout' && e[2].order_id === '77') && told.uet.some((e) => e === 'purchase') && told.clarity.some((e) => e[1] === 'purchase') && told.hj.some((e) => e[1] === 'purchase'), JSON.stringify(told));
  await page.run(`['wa','mail','link'].forEach(i=>{const a=document.getElementById(i);a.addEventListener('click',e=>e.preventDefault());a.click()});1`);
  google = await layer();
  check('WhatsApp and email count, other links do not', google.filter((e) => e[1] === 'contact').map((e) => e[2].method).join() === 'phone,whatsapp,email', JSON.stringify(google.filter((e) => e[1] === 'contact')));
  const forms = [`new CustomEvent('openplug-forms:sent',{detail:{form:5}})`, `new CustomEvent('wpcf7mailsent',{detail:{contactFormId:6}})`];
  await page.run(`${forms.map((f) => `document.dispatchEvent(${f})`).join(';')};document.body.dispatchEvent(new CustomEvent('fluentform_submission_success',{detail:{form_id:7}}));jQuery(document).trigger('nfFormSubmitResponse',{id:8});1`);
  google = await layer();
  check('forms of other plugins', google.filter((e) => e[1] === 'generate_lead').map((e) => e[2].form_id).join() === 'quote,5,6,7,8');
  check('nothing breaks', page.errors.length === 0, page.errors);
  const heard = JSON.parse(await page.run(`fbq.queue.length+0?JSON.stringify([fbq.queue.length,clarity.q.filter(e=>e[0]==='event').length]):'[]'`));
  await page.run(`window.said.marketing=0;document.dispatchEvent(new CustomEvent('wp_listen_for_consent_change'));openplugTags.tell('form',{form:'late'});1`);
  check('a yes taken back: who had it hears nothing more, the others do', await page.run(`fbq.queue.length+','+clarity.q.filter(e=>e[0]==='event').length`) === `${heard[0]},${heard[1] + 1}`);

  // A form sent by opening the page again, with the thanks in it.
  const thanks = php(`return get_permalink(wp_insert_post(array('post_type'=>'page','post_title'=>'Thanks','post_status'=>'publish','post_content'=>'<div class="frm_forms" id="frm_form_12_container"><div class="frm_message">Thanks</div></div>')));`);
  settings({ consent: 'free' });
  await page.go(thanks);
  check('a form that opens the page again counts too', (await layer()).filter((e) => e[1] === 'generate_lead').map((e) => e[2].form_id).join() === '12');
  settings({});

  // The consent mode of Google, as iubenda, Cookiebot and others speak it.
  banner(`<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('consent','default',{ad_storage:'denied',analytics_storage:'denied',functionality_storage:'denied'});gtag('consent','default',{ad_storage:'granted',region:['US']});</script>`);
  await page.go(post[0]);
  check('consent mode: nothing before', asked().length === 0, asked());
  await page.run(`gtag('consent','update',{ad_storage:'granted'});1`);
  await page.run('new Promise(r=>setTimeout(r,300))');
  check('consent mode: only marketing', asked().some((a) => a.includes('facebook')) && !asked().some((a) => /clarity|hotjar|stats\.example/.test(a)), asked());
  check('the banner speaks to Google, not we', (await layer()).filter((e) => e[0] === 'consent').length === 3);

  // Who chose not to ask.
  banner('');
  settings({ consent: 'free' });
  await page.go(post[0]);
  check('without asking, if chosen so', Object.values(hosts).every((h) => asked().some((a) => a.includes(h))));
  settings({});

  // Forms and contacts not counted.
  settings({ events: ['form'], consent: 'free' });
  await page.go(post[0]);
  await page.run(`document.querySelector('#tel').click();1`);
  check('what is not to be counted is not', !(await layer()).some((e) => e[1] === 'contact'));
  settings({});
  await page.close();
}
const left = uninstall('openplug-tags');
check('nothing left', left.length === 0, left);
finish('tags');
