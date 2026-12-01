@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-libertas-green focus:ring-libertas-green rounded-md shadow-sm']) }}>