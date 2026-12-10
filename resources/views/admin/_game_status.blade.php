<span @class(['tag', 'good' => $g->status === 'won', 'bad' => $g->status === 'lost', 'gold' => in_array($g->status, ['active', 'waiting'])])>{{ $g->status }}</span>
