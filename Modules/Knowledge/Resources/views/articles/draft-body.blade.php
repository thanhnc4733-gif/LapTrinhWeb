<style>
.knw-draft {overflow-wrap:anywhere;line-height:1.75}
.knw-draft :is(h1,h2,h3,h4,h5,h6) {font-weight:700;margin:1em 0 .4em;font-size:1.2em}
.knw-draft h1 {font-size:1.6em}
.knw-draft p {margin:.6em 0}
.knw-draft ul {list-style:disc;padding-left:1.6em}
.knw-draft ol {list-style:decimal;padding-left:1.6em}
.knw-draft :is(td,th) {border:1px solid #cbd5e1;padding:.5em .8em}
.knw-draft :is(th,pre) {background:#f1f5f9}
.knw-draft pre {padding:1em;overflow:auto}
</style>
{{-- Only HTML returned by DraftMarkdown::html. Never insert raw article content here. --}}
<article class="knw-draft mt-5 overflow-x-auto p-6 bg-white border rounded-xl">{!! $html !!}</article>
