@props(['url'])
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
{{-- Absolute and remote on purpose: mail clients cannot resolve a relative
     asset path, and inlining the logo would bloat every message. --}}
<img src="https://corepathbpo.com/logo-transparent.png" class="logo" alt="{{ $slot }}">
</a>
</td>
</tr>
