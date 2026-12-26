<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
date_default_timezone_set('PRC');

/**
 * cPlayer for Typecho 本地播放版
 *
 * @package cPlayer
 * @author journey.ad（原作者）
 * @author 饭饭
 * @version 2.0.3
 * @dependence 13.12.12-*
 * @link https://github.com/noisky/cPlayer-Typecho-Plugin
 */

class cPlayer_Plugin implements Typecho_Plugin_Interface
{
    //此变量用以在一个变量中区分多个播放器实例
    protected static $playerID = 0;
    protected static $hasPlayer = false;
    protected static $VERSION = '2.0.3';
    /**
     * 激活插件方法,如果激活失败,直接抛出异常
     * 
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function activate()
    {
        Typecho_Plugin::factory('Widget_Abstract_Contents')->contentEx = array('cPlayer_Plugin','playerparse');
        Typecho_Plugin::factory('Widget_Abstract_Contents')->excerptEx = array('cPlayer_Plugin','playerparse');
        Typecho_Plugin::factory('admin/write-post.php')->bottom = array('cPlayer_Plugin', 'Insert');
        Typecho_Plugin::factory('admin/write-page.php')->bottom = array('cPlayer_Plugin', 'Insert');
        Typecho_Plugin::factory('Widget_Archive')->header = array('cPlayer_Plugin','header');
        Typecho_Plugin::factory('Widget_Archive')->footer = array('cPlayer_Plugin','footer');
        $info = self::is_really_writable(dirname(__FILE__)."/cache") ? "插件启用成功！！" : "cPlayer插件目录的cache目录不可写，可能会导致博客加载缓慢！"; 
        return _t($info);
    }


    /**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     * 
     * @static
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function deactivate()
    {
        // 使用插件绝对路径，避免依赖当前工作目录
        $files = glob(dirname(__FILE__) . '/cache/*');
        foreach($files as $file){
            if (is_file($file)){
                @unlink($file);
            }
        }
        return _t('cPlayer插件禁用成功，所有缓存已清空!');
    }


    /**
     * 获取插件配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form 配置面板
     * @return void
     */
    public static function config(Typecho_Widget_Helper_Form $form)
    {
        if (isset($_GET['action']) && $_GET['action'] == 'deletefile')
            self::deletefile();

        $cdn = new Typecho_Widget_Helper_Form_Element_Text(
            'cdn', null, '',
            _t('播放器脚本 CDN 前缀'),
            _t('填写 cplayer.js 所在目录的地址，例如 https://cdn.example.com/cPlayer/；留空使用插件本地资源'));
        $cdn->input->setAttribute('class','w-50');
        $form->addInput($cdn);

        $nolyric = new Typecho_Widget_Helper_Form_Element_Text(
            'nolyric', null, '找不到歌词的说…(⊙﹏⊙)',
            _t('找不到歌词时显示的文字'), _t('找不到歌词时显示的文字'));
        $nolyric->input->setAttribute('placeholder','找不到歌词的说…(⊙﹏⊙)');
        $form->addInput($nolyric);

        $notlyric = new Typecho_Widget_Helper_Form_Element_Text(
            'notlyric', null, '翻译不存在的说…╮(╯▽╰)╭',
            _t('翻译不存在时显示的文字'), _t('翻译不存在时显示的文字'));
        $notlyric->input->setAttribute('placeholder','翻译不存在的说…╮(╯▽╰)╭');
        $form->addInput($notlyric);

        $submit = new Typecho_Widget_Helper_Form_Element_Submit();
        $submit->value(_t('清空歌词和封面缓存'));
        $submit->input->setAttribute('class','btn btn-s btn-warn btn-operate');
        $submit->input->setAttribute('formaction',Typecho_Common::url('/options-plugin.php?config=cPlayer&action=deletefile',Helper::options()->adminUrl));
        $form->addItem($submit);
    }


    /**
     * 缓存清空
     *
     * @access private
     * @return void
     */
    private function deletefile()
    {
        $path = __TYPECHO_ROOT_DIR__ .'/usr/plugins/cPlayer/cache/';

        foreach (glob($path.'*') as $filename) {
            @unlink($filename);
        }

        Typecho_Widget::widget('Widget_Notice')->set(_t('歌词和封面缓存已清空!'),NULL,'success');

        Typecho_Widget::widget('Widget_Options')->response->goBack();
    }


    /**
     * 个人用户的配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form
     * @return void
     */
    public static function personalConfig(Typecho_Widget_Helper_Form $form)
    {}


    /**
     * 插件的实现方法
     *
     * @access public
     * @return void
     */
    public static function Insert()
    {
        ?>
        <style>
            li#wmd-music-button{font-size: 20px;line-height: 20px;height: 20px;width: 20px;}#cft-shell{position:fixed;top:0;left:0;width:100%;height:100%;background-color:rgba(0,0,0,0.5);z-index:999;}#cft-shell-tips{position:absolute;top:0;height:1.8em;line-height:1.8em;display:block;font-size:1.8em;left:0;margin:0;width:100%;z-index:10;text-align:center;background:#e6efc2;color:#264409;transition:top .2s}#cft-shell-content{position:absolute;top:50%;transform:translate3D(0,-50%,0);-webkit-transform:translate3D(0,-50%,0);width:100%;max-width: 70%;left: 15%;}.media-modal-content{width:auto;margin:0 auto;padding:15px 0;background-color:#f3f3f3}#cft-shell-close{float:right;margin-right:15px;color:#333;width:20px;text-align:center;font-weight:bold}.media-frame-title{padding-left:20px}.media-frame-router{padding-left:20px}.media-router a{display:inline-block;padding:2px 6px;border:1px;border-style:solid solid none;border-radius:2px;border-color:#f3f3f3;outline:0;text-decoration:none}.media-router a.active{display:inline-block;padding:2px 6px;border:1px;border-style:solid solid none;border-radius:2px;border-color:#ccc;outline:0;text-decoration:none;color:#333;background-color:#fefefe}.media-frame-content{padding:20px;background-color:#fefefe;max-height:600px;overflow-y:auto}.cft-ul{list-style:none;padding:0;margin:0}.cft-ul li{display:none;margin:0;padding:0}.cft-ul li.active{display:block;margin:0;padding:0}.cft-li input[type=text]{right:0;width:100%;padding:4px;margin:4px 0}div>label{margin-right:0 4px 0 0}.cft-textarea{width:100%;margin-top:0;margin-bottom:0;height:150px}.media-frame-toolbar{overflow:hidden;margin:20px 20px 0 20px}#cft-shell-insert{float:right}div.media-local-songs{background-color:#eee;padding:10px 5px;margin-bottom:20px;border:1px;border-color:#ccc;border-style:dashed}a.media-local-songs-add{font-size:3em;line-height:1em;color:#666;background-color:#eee;width:100%;margin:.2em 0 0 0;display:inline-block;text-align:center;outline:0;text-decoration:none;transition:.2s}a.media-local-songs-add:hover{background-color:#ccc}#media-toolbar-code{background-color:#fefefe;padding:4px;margin-bottom:10px;height:120px;max-height:120px;width:100%;display:none}media-frame-content::-webkit-scrollbar-track-piece{background:#eee}.media-frame-content::-webkit-scrollbar{width:5px;height:5px}.media-frame-content::-webkit-scrollbar-thumb{height:40px;background-color:#ccc;border-radius:1px}.media-frame-content::-webkit-scrollbar-thumb:hover{background-color:#bbb}
        </style>
        <div id="cft-shell" style="display:none">
            <div id="cft-shell-tips"></div>
            <div id="cft-shell-content" class="media-modal">
                <div class="media-modal-content">
                    <a id="cft-shell-close" class="media-modal-close" href="javascript:void(0);" onclick="return false;">X</a>
                    <div id="cft-shell-body">
                        <div class="media-frame-title">
                            <h2>插入本地音乐</h2>
                        </div>
                        <div class="media-frame-content">
                            <ul class="cft-ul">
                                <li class="cft-li active" data-type="local">
                                    <a class="media-local-songs-add" href="javascript:void(0);" onclick="return false;">+</a>
                                </li>
                            </ul>
                        </div>
                        <div class="media-frame-toolbar">
                            <div class="media-toolbar">
                                <textarea id="media-toolbar-code"></textarea>
                                <div class="media-toolbar-primary">
                                    <input id="autoplay" type="checkbox"><label for="autoplay">自动播放</label>
                                    <button class="btn primary" id="cft-shell-insert">插入至文章</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
        <script type="text/javascript">
        $(function() {
            /* 判断是否为默认编辑器插入音乐按钮 */
            if($('#wmd-button-row').length>0) {
                $('#wmd-button-row').prepend('<li class="wmd-button" id="wmd-music-button" title="插入音乐 Alt + M">♫</li>');
            }else if($('#text-editormd').length>0){
                $('#text-editormd').bind('click', function(e) {
                    $('ul.editormd-menu').prepend('<li><a href="javascript:;" id="wmd-music-button" title="插入音乐 (Alt + M)" unselectable="on"><i class="fa fa-music" name="music" unselectable="on"></i></a></li>');
                    if($('ul.editormd-menu li a#wmd-music-button').length > 0) $(this).unbind(e);
                });
            }else if($('#text-wangEditor').length>0){
                $('#text-wangEditor').bind('click', function(e) {
                    $('div.w-e-toolbar').prepend('<div class="w-e-menu" id="wmd-music-button" title="插入音乐 (Alt + M)" style="z-index:2;"><i class="w-e-icon-music"><i></i></i></div>');
                    if($('div.w-e-toolbar div.w-e-menu i.w-e-icon-music').length > 0) $(this).unbind(e);
                });
            }
            else {
                $('#text').before('<a id="wmd-music-button" title="插入音乐 Alt + M" href="javascript:void(0)" onclick="return false;">插入歌曲</a>');
            }
            /* 为编辑器按钮增加点击事件 */
            $(document).on('click', '#wmd-music-button', function() {
                $('#cft-shell').show();
            });
            $(document).on('click', '#cft-shell-close', function() {
                $('#cft-shell').hide();
            });
            
            /* 增加各种快捷键操作 */
            $(document).on('keydown', function(e){  
                
                /* Alt+M 调出插件面板 */
                if(e.altKey && e.keyCode == '77') 
                    $('#wmd-music-button').click();

                /* ESC 关闭插件面板 */
                if(e.keyCode == '27')
                    $('#cft-shell-close').click();
            })

            $(document).ready(function(){
                var $div = $("div#cft-shell-content");
                $div.bind("mousedown",function(event){
                    $div.css('cursor', 'move');
                    var offset_x = $(this)[0].offsetLeft;
                    var offset_y = $(this)[0].offsetTop;
                    var mouse_x = event.pageX;
                    var mouse_y = event.pageY;
                    $("#cft-shell-body").bind("mousemove", function(e){
                        $(this).css('cursor', 'auto');
                        if (e.stopPropagation) e.stopPropagation();
                            else e.cancelBubble = true;
                    });
                    $(document).bind("mousemove",function(ev){
                        var _x = ev.pageX - mouse_x;
                        var _y = ev.pageY - mouse_y;
                        var now_x = (offset_x + _x ) + "px";
                        var now_y = (offset_y + _y ) + "px";
                        $div.css({
                            top:now_y,
                            left:now_x
                        });
                    });
                });
                $(document).bind("mouseup",function(){
                    $(this).unbind("mousemove");
                    $div.css('cursor', 'auto');
                });
            })

            $(document).on('click', '#cft-shell-insert', function() {
                grin(parse_local());
            });
            var songs_div = `
<div class="media-local-songs">
    <a href="javascript:void(0);" style="float: right;color: #333;" onclick="$(this).parent().remove();return false;">X</a>
    歌曲链接：<input type="text" name="song_url" placeholder="https://…">
    标题：<input type="text" name="song_name" placeholder="好久不见" style="width: 180px">
    艺术家：<input type="text" name="song_artist" placeholder="陈奕迅" style="width: 180px"><br>
    歌词：
    <textarea class="cft-textarea large-text lyric" cols="30" rows="9" placeholder="请输入lrc格式的歌词文本或歌词链接"></textarea><br>
    歌词翻译：
    <textarea class="cft-textarea large-text tlyric" cols="30" rows="9" placeholder="请输入lrc格式的歌词翻译文本或歌词翻译链接"></textarea>
</div>
`;          
            $(document).on('click', 'a.media-local-songs-add', function() {
                $(songs_div).insertBefore('a.media-local-songs-add');
                $(".media-frame-content").animate({scrollTop:$(".media-frame-content")[0].scrollHeight}, 350,'linear');
            })
            $('a.media-local-songs-add').click();
        })
        $('#cft-shell-tips').text('请在下方填写本地音频地址、歌词和艺术家信息').delay(3000).slideToggle();

        function parse_local(){
            var autoplay = document.getElementById('autoplay').checked;
            var code_player = String.format("[player autoplay='{0}']\n{mp3}[/player]\n", autoplay);
            var code_mp3 = `[mp3 url="{url}" artist="{artist}" name="{name}" {else}]\n[lrc]\n{lrc}\n[/lrc]\n[tlrc]\n{tlrc}\n[/tlrc]\n[/mp3]\n`;
            var mp3 = '';
            for(var i=0; i < $('.cft-li[data-type=local]').children().filter('.media-local-songs').length; i++){
                var dom = $('.cft-li[data-type=local]').children().filter('.media-local-songs')[i];
                var song = new Object();
                
                song.url =  $(dom).children().filter('input[name=song_url]').val();
                song.name =  $(dom).children().filter('input[name=song_name]').val();
                song.artist =  $(dom).children().filter('input[name=song_artist]').val();
                song.lrc =  $(dom).children().filter('textarea.lyric').val();
                song.tlrc =  $(dom).children().filter('textarea.tlyric').val();
                
                _temp = code_mp3.replace('{url}', song.url);
                _temp = _temp.replace('{artist}', song.artist);
                _temp = _temp.replace('{name}', song.name);
                
                _temp2 = '';
                if (isURL(song.lrc)){
                    _temp2 += String.format('lrc="{0}" ', song.lrc);
                    _temp = _temp.replace('[lrc]\n{lrc}\n[/lrc]\n', '');
                }else _temp = _temp.replace('{lrc}', song.lrc);

                if (isURL(song.tlrc)){
                    _temp2 += String.format('tlrc="{0}" ', song.tlrc);
                    _temp = _temp.replace('[tlrc]\n{tlrc}\n[/tlrc]\n', '');
                }else _temp = _temp.replace('{tlrc}', song.tlrc);
                
                _temp = _temp.replace('{else}', _temp2);
                mp3 += _temp;
            }
            var player = code_player.replace('{mp3}', mp3)
            return player;
        }
        
        function isURL(str){
            return !!str.match(/((http|ftp|https):\/\/([\w\-]+\.)+[\w\-]+(\/[\w\u4e00-\u9fa5\-\.\/?\@\%\!\&=\+\~\:\#\;\,]*)?)/ig);
        }
        
        function grin(tag) {
            var myField;
            if ($('textarea#text').css('display') == 'none'){
                $('#media-toolbar-code').val(tag);
                $('#media-toolbar-code').show();
                $('#cft-shell-tips').text('当前编辑器不支持自动插入，请手动复制').slideToggle().delay(5000).slideToggle();
            } else {
                myField = document.getElementById('text');
                if (document.selection) {
                    myField.focus();
                    sel = document.selection.createRange();
                    sel.text = tag;
                    myField.focus();
                }else if (myField.selectionStart || myField.selectionStart == '0') {
                    var startPos = myField.selectionStart;
                    var endPos = myField.selectionEnd;
                    var cursorPos = startPos;
                    myField.value = myField.value.substring(0, startPos)
                    + tag
                    + myField.value.substring(endPos, myField.value.length);
                    cursorPos += tag.length;
                    myField.focus();
                    myField.selectionStart = cursorPos;
                    myField.selectionEnd = cursorPos;
                } else {
                    myField.value += tag;
                    myField.focus();
                }
                $('#cft-shell-tips').text('代码已插入至文章内光标所在位置').slideToggle().delay(5000).slideToggle()
            }
        }
                
        String.format = function(src){
            if (arguments.length == 0) return null;
            var args = Array.prototype.slice.call(arguments, 1);
            return src.replace(/\{(\d+)\}/g, function(m, i){
                return args[i];
            });
        }
        </script>

        <?php
    }


    /**
     * 初始化变量
     * 
     * @return void
     */
    public static function header()
    {
        // 样式与脚本改为在 footer() 按需输出，保留空方法以兼容已激活站点的钩子注册。
    }


    /**
     * 尾部解析播放器属性并构造播放器
     *
     *
     * @return void
     */
    public static function footer()
    {
        if (!self::$hasPlayer) {
            return;
        }
        $playerurl = Helper::options()->pluginUrl.'/cPlayer/assets/dist/';
        $VERSION = self::$VERSION;
        $cdn = Typecho_Widget::widget('Widget_Options')->plugin('cPlayer')->cdn;
        $cdn = trim((string)$cdn);
        $scripturl = $cdn
            ? rtrim($cdn, '/').'/cplayer.js?v='.$VERSION
            : $playerurl.'cplayer.js?v='.$VERSION;
        // 将配置生成的地址安全写入 JavaScript
        $scripturlJs = json_encode(
            $scripturl,
            JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        );
        echo <<<EOF
<!-- cPlayer Start -->
<style>
/* 播放按钮：加载中三角变淡并显示转圈 */
c-player .play-icon { position: relative; }
c-player.cp-loading .play-icon svg { opacity: .35; }
c-player.cp-loading .play-icon::after {
  content: ""; position: absolute; top: 3px; right: 3px; bottom: 3px; left: 3px;
  border: 3px solid rgba(255,255,255,.35); border-top-color: #fff;
  border-radius: 50%; box-sizing: border-box; pointer-events: none;
  animation: cp-spin .8s linear infinite;
}
/* 进度条：加载中显示流光 */
c-player.cp-loading .time-body {
  background-image: linear-gradient(90deg, #ccc 0, #9bd 50%, #ccc 100%);
  background-size: 200% 100%;
  animation: cp-shimmer 1.2s linear infinite;
}
/* 加载失败：按钮变灰 */
c-player.cp-error .play-icon { background-color: #bbb; }
@keyframes cp-spin { to { transform: rotate(360deg); } }
@keyframes cp-shimmer { to { background-position: -200% 0; } }
/* 尊重“减少动态效果”设置 */
@media (prefers-reduced-motion: reduce) {
  c-player.cp-loading .play-icon::after,
  c-player.cp-loading .time-body { animation-duration: 3s; }
}
</style>
<script>
"use strict";
(function(){
var cPlayers = window.cPlayers = window.cPlayers || [];
var cPlayerOptions = window.cPlayerOptions = window.cPlayerOptions || [];
if (!cPlayerOptions.length) {
    return;
}
var cp = function(){
    // 加载态控制：点击播放到真正出声之间显示过渡效果
    var bindLoading = function(element, music){
        var root = element.querySelector('c-player');
        var btn = root && root.querySelector('.play-icon');
        var slowTimer = null;
        if(!root || !btn) return;
        var on = function(){
            root.classList.remove('cp-error');
            root.classList.add('cp-loading');
            btn.setAttribute('aria-busy', 'true');
            btn.setAttribute('title', '音乐加载中…');
            clearTimeout(slowTimer);
            // 超过 8 秒仍未出声，提示网络较慢
            slowTimer = setTimeout(function(){ btn.setAttribute('title', '网络较慢，仍在加载…'); }, 8000);
        };
        var off = function(){
            clearTimeout(slowTimer);
            root.classList.remove('cp-loading');
            btn.removeAttribute('aria-busy');
            // 失败状态保留重试提示
            if(!root.classList.contains('cp-error')) btn.removeAttribute('title');
        };
        // 开始加载：点击播放时数据不足，或播放中缓冲不足
        music.addEventListener('play', function(){ if(music.readyState < 3) on(); });
        music.addEventListener('waiting', on);
        // 结束加载：真正出声、暂停、播放结束、被清空
        music.addEventListener('playing', off);
        music.addEventListener('pause', off);
        music.addEventListener('ended', off);
        music.addEventListener('emptied', off);
        // 加载失败：复位播放图标并标记错误
        music.addEventListener('error', function(){
            off();
            music.pause();
            root.classList.add('cp-error');
            btn.setAttribute('title', '加载失败，点击重试');
        });
        // 失败后再次点击：必须先 load() 才会重新请求
        btn.addEventListener('click', function(){ if(music.error) music.load(); }, true);
        // 未加载完成时拦截进度条拖动，避免 duration 为 NaN 抛错
        root.addEventListener('mousedown', function(ev){
            var t = ev.target;
            while(t && t !== root){
                if(t.classList && t.classList.contains('time')){
                    if(!isFinite(music.duration)) ev.stopPropagation();
                    return;
                }
                t = t.parentNode;
            }
        }, true);
    };
    var len = cPlayerOptions.length;
    for(var i=0;i<len;i++){
        var element = document.getElementById('player' + cPlayerOptions[i]['id'])
        while (element.hasChildNodes()) {
            element.removeChild(element.firstChild);
        };
        cPlayers[i] = new cPlayer({
            element: element,
            list: cPlayerOptions[i]['list'],
        });
        // 不预载：点击播放前不请求音频
        cPlayers[i].music.preload = 'none';
        bindLoading(element, cPlayers[i].music);
        if(cPlayerOptions[i]['autoplay'] === 'true') cPlayers[i].music.autoplay = true;
    };
    window.cPlayers = [];window.cPlayerOptions = [];
};
var script = document.createElement('script');
script.type = "text/javascript";
script.src = {$scripturlJs};
script.async = true;
script.crossOrigin = "anonymous";
if(script.readyState){  //IE
    script.onreadystatechange = function(){
        if (script.readyState == "loaded" ||
            script.readyState == "complete"){
            script.onreadystatechange = null;
            cp();
        }
    };
}else{  //Others
    script.onload = function(){
        cp();
    };
}
document.head.appendChild(script);
})();
</script>
<!-- cPlayer End -->
EOF;
    }


    /**
     * 内容标签替换
     * 
     * @param string $content
     * @return string
     */
    public static function playerparse($content,$widget,$lastResult)
    {
        $content = empty($lastResult) ? $content : $lastResult;

        if ($widget instanceof Widget_Archive) {

            //当没有标签时候就直接return提高运行效率
            if ( false === strpos( $content, '[' ) ) {
                return $content;
            }

            $pattern = self::get_shortcode_regex( array('player') );
            $content = preg_replace_callback("/$pattern/",array('cPlayer_Plugin','parseCallback'), $content);

        }

        return $content;
    }


    /**
     * 回调解析
     * @param unknown $matches
     * @return string
     */
    public static function parseCallback($matches)
    {
        /*
            $mathes array
            * 1 - An extra [ to allow for escaping shortcodes with double [[]]
            * 2 - The shortcode name
            * 3 - The shortcode argument list
            * 4 - The self closing /
            * 5 - The content of a shortcode when it wraps some content.
            * 6 - An extra ] to allow for escaping shortcodes with double [[]]
         */

        // allow [[player]] syntax for escaping the tag
        if ( $matches[1] == '[' && $matches[6] == ']' ) {
            return substr($matches[0], 1, -1);
        }
        //播放器id
        $id = self::getUniqueId();
        //还原转义后的html
        //[player title=&quot;Test Abc&quot; artist=&quot;haha&quot; id=&quot;1234543&quot;/]
        $attr = htmlspecialchars_decode($matches[3]);
        //[player]标签的属性，类型为array
        $atts = self::shortcode_parse_atts($attr);
        //开始解析音乐地址
        $result = array();
        //解析[player]标签内的本地音频地址
        if (isset($atts['url'])){
            $r = self::parse($matches[5], $atts);
            if ($r) $result = array_merge($result, $r);
        }
        //解析[player][/player]内部的[mp3]标签
        if ($matches[4] != '/' && $matches[5]){
            //获取正则
            $regex = self::get_shortcode_regex(array('mp3'));
            //过滤html标签并还原转义后的字符
            $content = htmlspecialchars_decode(strip_tags($matches[5]));
            //开始解析
            if ( ( false !== strpos( $content, '[' ) ) && preg_match_all("/$regex/", $content , $all)){
                foreach ($all[0] as $k=>$v){
                    $a = self::shortcode_parse_atts($all[3][$k]);
                    //获取所有music信息
                    $r = self::parse(trim($all[5][$k]), $a);
                    if ($r) $result = array_merge($result, $r);
                }
            }
        }
        //没有歌曲时候直接返回空值避免出错
        if (empty($result)) return '';
        //播放器默认属性
        $data = array(
            'id' => $id
        );
        //设置播放器属性
        if(!empty($atts)){
            foreach ($atts as $k => $att) {
                $data[$k] = $atts[$k];
            }
        }
        //输出代码
        $playerCode =  '<div id="player'.$id.'" class="cPlayer">
        ';

        //nolyric
        $nolyric = Typecho_Widget::widget('Widget_Options')->plugin('cPlayer')->nolyric;
        if (!$nolyric) $nolyric = '找不到歌词的说…(⊙﹏⊙)';

        //notlyric
        $notlyric = Typecho_Widget::widget('Widget_Options')->plugin('cPlayer')->notlyric;
        if (!$notlyric) $notlyric = '翻译不存在的说…╮(╯▽╰)╭';

        //歌词
        if (!empty($result)){
            foreach ($result as $k=>$v){
                //歌词不存在的时候输出'no lyric'
                $result[$k]['lyric'] = $v['lyric'] ? $v['lyric'] : "[00:00.00]$nolyric\n[99:00.00] ";
                $result[$k]['transLyric'] = $v['transLyric'] ? $v['transLyric'] : "[00:00.00]$notlyric\n[99:00.00] ";
            }
        }
        $playerCode .= "</div>\n";
        //开始添加歌曲列表
        $data['list'] = $result;
        //加入头部数组
        // 防止歌词、标题等内容破坏内联脚本
        $js = json_encode(
            $data,
            JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
            | JSON_UNESCAPED_UNICODE
        );
        self::$hasPlayer = true;
        $playerCode .= <<<EOF
<script>(window.cPlayerOptions=window.cPlayerOptions||[]).push({$js});</script>
EOF;

        return $playerCode;
    }


    /**
     * 获取一个唯一的id以区分各个播放器实例
     * @return number
     */
    public static function getUniqueId()
    {
        self::$playerID++;
        return self::$playerID;
    }


    /**
     * 根据参数进一步解析得到歌曲的信息
     * 
     * @param string $content 标签内的内容，如歌词
     * @param array $atts 歌曲的属性
     * @return array 包含解析结果的数组
     */
    private static function parse($content = '',$atts = array())
    {
        //过滤html标签避免出错
        $content = strip_tags($content);
        //取出[lrc]
        $lyric = false;
        if( preg_match('/\[(lrc)](.*?)\[\/\\1]/si', $content ,$lyrics) ){
            $lyric = $lyrics[2];
        }
        //取出[tlrc]
        $tlyric = false;
        if( preg_match('/\[(tlrc)](.*?)\[\/\\1]/si', $content ,$tlyrics) ){
            $tlyric = $tlyrics[2];
        }
        //最终结果
        $return = array();
        //解析歌词，如果没有[lrc][/lrc]文本歌词但是有lrc的url的话直接从url中读取并缓存
        if(isset($atts['lrc']) && !$lyric){
            if($c = self::getlrc($atts['lrc']))
                $lyric = $c;
        }
        //解析歌词，如果没有[tlrc][/tlrc]文本歌词但是有tlrc的url的话直接从url中读取并缓存
        if(isset($atts['tlrc']) && !$tlyric){
            if($c = self::getlrc($atts['tlrc']))
                $tlyric = $c;
        }

        //本地音频必须提供url
        if (!isset($atts['url'])) {
            return $return;
        }

        $atts['lyric'] = $lyric;
        $atts['transLyric'] = $tlyric;
        unset($atts['id'], $atts['type']);

        //根据歌曲名和艺术家自动查找封面
        if ((!isset($atts['cover'])) || (isset($atts['cover']) && $atts['cover'] == 'search')) {
            $name = isset($atts['name']) ? $atts['name'] : '';
            $artist = isset($atts['artist']) ? $atts['artist'] : '';
            $words = $name.' '.$artist;
            if ($name || $artist) {
                if ($p = self::getcover($words)) {
                    $atts['cover'] = $p;
                } elseif ($artist && ($p = self::getcover($artist))) {
                    $atts['cover'] = $p;
                }
            }
        }

        //标题和艺术家
        if (!isset($atts['artist'])) $atts['artist'] = 'Unknown';
        if (!isset($atts['name'])) $atts['name'] = 'Unknown';

        //不使用封面时输出空值
        if (isset($atts['cover'])){
            if ($atts['cover'] == 'false' || !(bool)$atts['cover'])
                $atts['cover'] = '';
            $atts['image'] = $atts['cover'];
        }

        $return[] = $atts;
        return $return;
    }

    /**
     * 通过关键词从豆瓣获取专辑封面链接，当缓存存在时则直接读取缓存
     * 
     * @param string $words
     * @return boolean|string
     */
    private static function getcover($words)
    {

        $key = 'cover_'.md5($words);

        if($g = self::cache_get($key)){
            if(!isset($g[0])) return false;
            return $g[0];
        }else{
            //缓存不存在时用豆瓣获取并存入缓存
            $arg = http_build_query(array('q' => $words,'count'=> 1 ));
            $url = false;
            $g = self::fetch_url('https://api.douban.com/v2/music/search?'.$arg);

            if ($g){
                $g = json_decode($g,true);
                if (
                    is_array($g)
                    && !empty($g['count'])
                    && !empty($g['musics'][0]['image'])
                ) {
                    $url = $g['musics'][0]['image'];
                    //换成大图
                    $url = str_replace("/spic/", "/mpic/", $url);
                }
            }
            //用array包裹这个变量就不会判断错误啦
            self::cache_set($key,array($url));
            return $url;

        }

    }


    /**
     * 通过url获取歌词内容，若缓存存在就直接读取缓存
     * 
     * @param string $url
     * @return boolean|string
     */
    private static function getlrc($url)
    {
        $key = 'lrc_'.md5($url);
        if($g = self::cache_get($key)){
            if(!isset($g[0])) return false;
            return $g[0];
        }else{
            //缓存不存在时用url获取并存入缓存
            $lyric = self::fetch_url($url);
            //用array包裹这个变量就不会判断错误啦
            self::cache_set($key,array($lyric));
            return $lyric;
        }
        
    }


    /**
     * 缓存写入
     * 
     * @param unknown $key
     * @param unknown $value
     * @return number
     */
    private static function cache_set($key, $value)
    {
        $cachedir = dirname(__FILE__)."/cache";

        $fp = @fopen($cachedir.'/'.$key,"c");
        if ($fp === false) {
            return false;
        }

        // 并发写入时加锁，避免缓存文件被截断或覆盖
        if (!@flock($fp, LOCK_EX)) {
            @fclose($fp);
            return false;
        }

        $serialized = serialize($value);
        @ftruncate($fp, 0);
        @rewind($fp);
        $status = @fwrite($fp, $serialized);
        @fflush($fp);
        @flock($fp, LOCK_UN);
        @fclose($fp);
        return $status;
    }


    /**
     * 缓存读取
     * 
     * @param unknown $key
     * @return mixed|boolean
     */
    private static function cache_get($key)
    {
        $cachedir = dirname(__FILE__)."/cache";

        //找到缓存直接读取缓存目录的文件
        $path = $cachedir . '/' . $key;
        if(file_exists($path)){
            $fp = @fopen($path, 'rb');
            if ($fp === false) {
                return false;
            }

            // 读取时加共享锁，避免读到未写完的缓存
            if (!@flock($fp, LOCK_SH)) {
                @fclose($fp);
                return false;
            }

            $content = @stream_get_contents($fp);
            @flock($fp, LOCK_UN);
            @fclose($fp);
            if ($content === false) {
                return false;
            }

            $value = @unserialize($content, array('allowed_classes' => false));
            return is_array($value) ? $value : false;
        }else{
            return false;
        }
    }


    /**
     * url抓取,两种方式,优先用curl,当主机不支持curl时候采用file_get_contents
     * 参数$data为数组，结构类似于
     * $data = array(
            'POST'       => '',
            'COOKIE'     => 'appver=2.0.2',
            'REFERER'    => 'http://music.163.com/',
            'HTTPHEADER' => '',
            'USERAGENT'  => ''
        );
     * 
     * @param unknown $url
     * @param array $data
     * @return boolean|mixed
     */
    private static function fetch_url($url,$data = null)
    {
        if(function_exists('curl_init')){
            $curl=curl_init();
            curl_setopt($curl,CURLOPT_URL,$url);
            if(isset($data['POST'])){
                if(is_array($data['POST'])) $data['POST'] = http_build_query($data['POST']);
                curl_setopt($curl,CURLOPT_POSTFIELDS,$data['POST']);
                curl_setopt($curl,CURLOPT_POST, true);
            }
            curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($curl, CURLOPT_BINARYTRANSFER, true);
            // 外部资源使用短超时，并校验证书
            curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, 2);
            curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 2);
            //若给定url自动跳转到新的url,有了下面参数可自动获取新url内容：302跳转
            curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1);
            //设置cURL允许执行的最长秒数。
            curl_setopt($curl, CURLOPT_TIMEOUT, 5);
            if(isset($data['HTTPHEADER'])) curl_setopt($curl, CURLOPT_HTTPHEADER, $data['HTTPHEADER']);
            if(isset($data['REFERER'])) curl_setopt($curl,CURLOPT_REFERER, $data['REFERER']);
            if(isset($data['COOKIE'])) curl_setopt($curl,CURLOPT_COOKIE, $data['COOKIE']);
            if(isset($data['USERAGENT'])) curl_setopt($curl,CURLOPT_USERAGENT, $data['USERAGENT']);
            $result=curl_exec($curl);
            $httpCode = curl_getinfo($curl,CURLINFO_HTTP_CODE);
            // echo("<script>console.log(".json_encode($httpCode).");</script>");
            if (PHP_VERSION_ID < 80500) {
                curl_close($curl);
            }
            if ($httpCode != 200) return false;
            return $result;
        }else{
            //若主机不支持openssl则file_get_contents不能打开https的url
            $result = @file_get_contents($url);
            if ($result !== false) {
                $headers = function_exists('http_get_last_response_headers')
                    ? http_get_last_response_headers()
                    : ($http_response_header ?? array());

                if (!empty($headers[0]) && strpos($headers[0], '200') !== false) {
                    return $result;
                }
            }
            return false;
        }
    }


    /**
     * Retrieve all attributes from the shortcodes tag.
     *
     * The attributes list has the attribute name as the key and the value of the
     * attribute as the value in the key/value pair. This allows for easier
     * retrieval of the attributes, since all attributes have to be known.
     *
     * @link https://github.com/WordPress/WordPress/blob/master/wp-includes/shortcodes.php
     * @since 2.5.0
     *
     * @param string $text
     * @return array|string List of attribute values.
     *                      Returns empty array if trim( $text ) == '""'.
     *                      Returns empty string if trim( $text ) == ''.
     *                      All other matches are checked for not empty().
     */
    private static function shortcode_parse_atts($text)
    {
        $atts = array();
        $pattern = '/([\w-]+)\s*=\s*"([^"]*)"(?:\s|$)|([\w-]+)\s*=\s*\'([^\']*)\'(?:\s|$)|([\w-]+)\s*=\s*([^\s\'"]+)(?:\s|$)|"([^"]*)"(?:\s|$)|(\S+)(?:\s|$)/';
        $text = preg_replace("/[\x{00a0}\x{200b}]+/u", " ", $text);
        if ( preg_match_all($pattern, $text, $match, PREG_SET_ORDER) ) {
            foreach ($match as $m) {
                if (!empty($m[1]))
                    $atts[strtolower($m[1])] = stripcslashes($m[2]);
                elseif (!empty($m[3]))
                $atts[strtolower($m[3])] = stripcslashes($m[4]);
                elseif (!empty($m[5]))
                $atts[strtolower($m[5])] = stripcslashes($m[6]);
                elseif (isset($m[7]) && strlen($m[7]))
                $atts[] = stripcslashes($m[7]);
                elseif (isset($m[8]))
                $atts[] = stripcslashes($m[8]);
            }
    
            // Reject any unclosed HTML elements
            foreach( $atts as &$value ) {
                if ( false !== strpos( $value, '<' ) ) {
                    if ( 1 !== preg_match( '/^[^<]*+(?:<[^>]*+>[^<]*+)*+$/', $value ) ) {
                        $value = '';
                    }
                }
            }
        } else {
            $atts = ltrim($text);
        }
        return $atts;
    }


    /**
     * Retrieve the shortcode regular expression for searching.
     *
     * The regular expression combines the shortcode tags in the regular expression
     * in a regex class.
     *
     * The regular expression contains 6 different sub matches to help with parsing.
     *
     * 1 - An extra [ to allow for escaping shortcodes with double [[]]
     * 2 - The shortcode name
     * 3 - The shortcode argument list
     * 4 - The self closing /
     * 5 - The content of a shortcode when it wraps some content.
     * 6 - An extra ] to allow for escaping shortcodes with double [[]]
     *
     * @link https://github.com/WordPress/WordPress/blob/master/wp-includes/shortcodes.php
     * @since 2.5.0
     *
     *
     * @param array $tagnames List of shortcodes to find. Optional. Defaults to all registered shortcodes.
     * @return string The shortcode search regular expression
     */
    private static function get_shortcode_regex( $tagnames = null )
    {
        $tagregexp = join( '|', array_map('preg_quote', $tagnames) );
    
        // WARNING! Do not change this regex without changing do_shortcode_tag() and strip_shortcode_tag()
        // Also, see shortcode_unautop() and shortcode.js.
        return
        '\\['                              // Opening bracket
        . '(\\[?)'                           // 1: Optional second opening bracket for escaping shortcodes: [[tag]]
        . "($tagregexp)"                     // 2: Shortcode name
        . '(?![\\w-])'                       // Not followed by word character or hyphen
        . '('                                // 3: Unroll the loop: Inside the opening shortcode tag
        .     '[^\\]\\/]*'                   // Not a closing bracket or forward slash
        .     '(?:'
        .         '\\/(?!\\])'               // A forward slash not followed by a closing bracket
        .         '[^\\]\\/]*'               // Not a closing bracket or forward slash
        .     ')*?'
        . ')'
        . '(?:'
        .     '(\\/)'                        // 4: Self closing tag ...
        .     '\\]'                          // ... and closing bracket
        . '|'
        .     '\\]'                          // Closing bracket
        .     '(?:'
        .         '('                        // 5: Unroll the loop: Optionally, anything between the opening and closing shortcode tags
        .             '[^\\[]*+'             // Not an opening bracket
        .             '(?:'
        . '\\[(?!\\/\\2\\])' // An opening bracket not followed by the closing shortcode tag
        .                 '[^\\[]*+'         // Not an opening bracket
        .             ')*+'
        .         ')'
        .         '\\[\\/\\2\\]'             // Closing shortcode tag
        .     ')?'
        . ')'
        . '(\\]?)';                          // 6: Optional second closing brocket for escaping shortcodes: [[tag]]
    }


    /**
     * Tests for file writability
     *
     * is_writable() returns TRUE on Windows servers when you really can't write to
     * the file, based on the read-only attribute. is_writable() is also unreliable
     * on Unix servers if safe_mode is on.
     *
     * @link    https://bugs.php.net/bug.php?id=54709
     * @param   string
     * @return  bool
     */
    private static function is_really_writable($file)
    {
        // Create cache directory if not exists
        if (!file_exists($file))
        {
            mkdir($file, 0755);
        }
        // If we're on a Unix server with safe_mode off we call is_writable
        if (DIRECTORY_SEPARATOR === '/' && (version_compare(PHP_VERSION, '5.4', '>=') OR ! ini_get('safe_mode')))
        {
            return is_writable($file);
        }
        /* For Windows servers and safe_mode "on" installations we'll actually
         * write a file then read it. Bah...
         */
        if (is_dir($file))
        {
            $file = rtrim($file, '/').'/'.md5(mt_rand());
            if (($fp = @fopen($file, 'ab')) === FALSE)
            {
                return FALSE;
            }
            fclose($fp);
            @chmod($file, 0777);
            @unlink($file);
            return TRUE;
        }
        elseif ( ! is_file($file) OR ($fp = @fopen($file, 'ab')) === FALSE)
        {
            return FALSE;
        }
        fclose($fp);
        return TRUE;
    }
}
