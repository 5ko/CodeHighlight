<?php if (!defined('PmWiki')) exit();
/**
  Programming languages syntax highlighting for PmWiki
  Written by (c) Petko Yotov 2023-2026   www.pmwiki.org/Petko
  
  This text is written for PmWiki; you can redistribute it and/or
  modify it under the terms of the GNU General Public License
  as published by the Free Software Foundation; either version 3
  of the License, or (at your option) any later version.
  See pmwiki.php for full details and lack of warranty.
  
  For Highlight.js, see lib/LICENSE

*/

$RecipeInfo['CodeHighlight']['Version'] = '2026-12-17';

SDVA($CodeHighlight, [
  'version' => '11.3.0',
  'css_light' => '',
  'css_dark' => '',
  'languages' => [],
  'CDN' => 'https://cdn.jsdelivr.net/gh/highlightjs/cdn-release@{version}/build', 
  'scanCDN' => false,
]);

function initCodeHighlight() {
  global $CodeHighlight, $EnableHighlight, $PmSyntax;
  $EnableHighlight = 1;
  
  $conf = extGetConfig($CodeHighlight);
  
  $light = $conf['css_light'];
  $dark = $conf['css_dark'];
  $languages = $conf['languages'];
  
  if($light && $light == $dark) $dark = false;
  
  $res = [];
  $attrs = [];
  $urlprefix = str_replace('{version}', $CodeHighlight['version'], $CodeHighlight['CDN']);
  
  if($light) {
    if(substr($light, -1) == '*') {
      $light = substr($light, 0, -1);
      $url = "$urlprefix/styles/$light.min.css";
    }
    else {
      $url = "lib/styles/$light.min.css";
    }
    if($dark) {
      $attrs[$url] = [ 'data-theme' => 'light' ];
    }
    $res[$url] = 1;
  }
  else {
    if(!IsEnabled($PmSyntax)) $PmSyntax = 1;
    $url = 'pmsyntax.highlight.css';
    $res[$url] = 1;
    if($dark) {
      $attrs[$url] = [ 'data-theme' => 'light' ];
    }
  }
  
  if($dark) {
    if(substr($dark, -1) == '*') {
      $dark = substr($dark, 0, -1);
      $url = "$urlprefix/styles/$dark.min.css";
    }
    else {
      $url = "lib/styles/$dark.min.css";
    }
    
    $attrs[$url] = [ 'data-theme' => 'dark', 'disabled'];
    $res[$url] = 1;
  }
  
  $res['lib/highlight.min.js'] = 1;
  
  foreach($languages as $lang) {
    if(substr($lang, -1) == '*') {
      $lang = substr($lang, 0, -1);
      $url = "$urlprefix/languages/$lang.min.js";
    }
    else {
      $url = "lib/languages/$lang.min.js";
    }
    $res[$url] = 1;
  }
  $resources = implode(' ', array_keys($res));
  
  extAddResource($resources, $attrs);
}

initCodeHighlight();


if($action == 'hub') {
  SDVA($MarkupDirectiveFunctions, ['highlightform'=>'FmtHighlightForm']);
}

function chScanResourceDir($dir) {
  $files = preg_grep('/^\\./', scandir($dir), PREG_GREP_INVERT);
  $files = preg_replace('/(\\.min)?\\.(css|js)$/', '', $files);
  sort($files);
  return $files;
}
function chScanCDN($base, $dir, $exclude) {
  global $CodeHighlight;
  static $res = [];
  if(!$res) {
    $lines = file("$base/lib/resources.txt");
    foreach($lines as $line) {
      if(!preg_match('!^(languages|styles)/([-\\w]+)\\.min\\.!', $line, $m)) continue;
      $res[$m[1]][] = $m[2];
    }
    foreach($res as $k=>&$a) {
      natcasesort($a);
    }
  }
  if($CodeHighlight['scanCDN']) {
    $urlprefix = str_replace('{version}', $CodeHighlight['version'], $CodeHighlight['CDN']);
    $cdn = file_get_contents("$urlprefix/$dir/");
    if(!$cdn) return [];
    preg_match_all("!build/$dir/([-\\w]+)\\.min\\.(css|js)!", $cdn, $m);
    $all = $m[1];
  }
  else {
    $all = $res[$dir];
  }
  $out = array_diff($all, $exclude);
  sort($out);
  return $out;
}
  
function FmtHighlightForm($pagename, $d, $args) {
  global $CodeHighlight, $EnableHighlight;
  static $styles = [], $stylesCDN = [], $languages = [], $languagesCDN = [];
  
  $conf = array_merge($CodeHighlight, extGetConfig());
  
  $base = $conf['=dir'];
  
  $mode = $args['mode'];
  if(substr($mode, 0, 3) == 'css') {
    if(!$styles) {
      $styles = chScanResourceDir("$base/lib/styles");
      $stylesCDN = chScanCDN($base, "styles", $styles);
    }
    
    if($mode == 'css_light')
      $out = "(:input select $mode '' 'PmSyntax ($[light+dark])':)";
    else 
      $out = "(:input select $mode '' '$[None]':)";
    
    foreach($styles as $name) {
      $out .= "(:input select $mode $name:)";
    }
    foreach($stylesCDN as $name) {
      $out .= "(:input select $mode $name* '$name (CDN)':)";
    }
  
  }
  elseif($mode == 'languages') {
    $commonlangs = array_flip(explode(' ', "bash c cpp csharp css diff go ini java javascript json less lua makefile markdown objectivec perl php php-template plaintext python python-repl r ruby rust scss shell swift typescript vbnet wasm xml yaml"));
    
    if(!$languages) {
      $languages = chScanResourceDir("$base/lib/languages");
      $exclude = array_merge($languages, array_keys($commonlangs));
      
      $languagesCDN = chScanCDN($base, "languages", $exclude);
    }
    
    $out = "* '''$[Common languages (included):]''' "
      . implode(', ', array_keys($commonlangs)) 
        . " %item column-span=all padding='.5em 0'%" 
        ." %list filterable columns=8.5em padding=0 list-style=none%\n";
    
    foreach($languages as $lang) {
      $out .= "* (:input checkbox languages[] $lang $lang title=\"Local\":)\n";
    }
    
    $out .= "* '''$[These can be loaded from CDN:]''' %item column-span=all padding-top=.5em%\n";
    
    foreach($languagesCDN as $lang) {
      $out .= "* (:input checkbox languages[] $lang* '$lang*' title=\"CDN\":)\n";
    }
  }
  return $out;
}

