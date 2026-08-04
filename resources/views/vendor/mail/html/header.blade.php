@props(['url'])
<tr>
<td align="center">
<table class="header-shell" align="center" width="600" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="header">
{{-- Set as text, not an image: mail clients block remote images by default,
     and a wordmark that depends on a deployed asset breaks the moment the
     file is missing. --}}
<a href="{{ $url }}" class="brand-name">{{ $slot }}</a>
<p class="header-tagline">Dedicated Staff &middot; Office-Based &middot; Fully Supported</p>
</td>
</tr>
<tr>
<td class="accent-bar" height="4" style="height: 4px; line-height: 4px; font-size: 0;">&nbsp;</td>
</tr>
</table>
</td>
</tr>
