{{-- Needs $rating (1 to 5) and $reviews. --}}
<span class="pc-st" style="--full:{{ round($rating / 5 * 100) }}%" role="img" aria-label="{{ __(':n out of 5', ['n' => $rating]) }}"></span>