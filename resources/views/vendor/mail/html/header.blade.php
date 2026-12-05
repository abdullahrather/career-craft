@props(['url'])
{{-- The logo atop every email: the mark as a PNG (mail clients don't show SVG) and the name as text, so it still reads when images are blocked. --}}
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block; text-decoration: none;">
<img src="{{ asset('mail-logo.png') }}" width="32" height="32" alt="" style="border: 0; vertical-align: middle;">
<span style="vertical-align: middle; margin-left: 8px; font-family: Georgia, 'Times New Roman', serif; font-size: 22px; font-weight: bold; color: #00453f;">Career<span style="font-family: Georgia, 'Times New Roman', serif; color: #e17100;">Craft</span></span>
</a>
</td>
</tr>
