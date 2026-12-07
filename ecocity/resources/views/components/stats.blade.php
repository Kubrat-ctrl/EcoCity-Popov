<section class="stats" aria-labelledby="stats-title">
    <h2 id="stats-title">EcoCity в цифрах</h2>
    <ul class="stats-grid">
        <li><span class="stat-num">{{ number_format($stats['users'], 0, ',', ' ') }}</span><span>волонтёров на платформе</span></li>
        <li><span class="stat-num">{{ number_format($stats['teams'], 0, ',', ' ') }}</span><span>активных команд</span></li>
        <li><span class="stat-num">{{ number_format($stats['events'], 0, ',', ' ') }}</span><span>завершённых мероприятий</span></li>
        <li><span class="stat-num">{{ number_format($stats['volunteers'], 0, ',', ' ') }}</span><span>участий в акциях</span></li>
    </ul>
</section>
