<?php

namespace Tests\Feature\DashSports;

use App\DashSports\Models\Game;
use App\DashSports\Models\Modality;
use App\DashSports\Models\Room;
use App\DashSports\Models\Student;
use App\DashSports\Models\Tournament;
use App\DashSports\Models\TournamentPlacement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_education_level_filters_games_champions_rankings_and_pagination(): void
    {
        foreach (['EM' => 'Ensino Médio', 'EF' => 'Fundamental II'] as $code => $level) {
            $a = Room::create(['name' => 'Sala A '.$code, 'level' => $level]);
            $b = Room::create(['name' => 'Sala B '.$code, 'level' => $level]);
            $modality = Modality::create(['name' => 'Futsal '.$code, 'identifier' => 'LEVEL-'.$code, 'education_level' => $level]);
            $tournament = Tournament::create(['modality_id' => $modality->id, 'status' => 'completed']);
            $base = ['modality_id' => $modality->id, 'home_room_id' => $a->id, 'away_room_id' => $b->id, 'tournament_id' => $tournament->id];
            Game::create([...$base, 'status' => 'finalized', 'home_score' => 2, 'away_score' => 1, 'winner_room_id' => $a->id]);
            Game::create([...$base, 'status' => 'in_progress']);
            foreach (range(1, 13) as $number) {
                Game::create([...$base, 'status' => 'scheduled']);
            }
        }

        foreach (['EM' => 'Ensino Médio', 'EF' => 'Fundamental II'] as $code => $level) {
            $this->get(route('dashsports.public.dashboard', ['education_level' => $code]))->assertOk()
                ->assertSee('Ensino Médio (EM)')->assertSee('Ensino Fundamental (EF)')
                ->assertSee('name="education_level" value="'.$code.'"', false)
                ->assertViewHas('statistics', ['completed' => 1, 'upcoming' => 13, 'ongoing' => 1])
                ->assertViewHas('upcomingGames', fn ($items) => $items->count() === 12 && $items->every(fn ($game) => $game->modality->education_level === $level) && str_contains($items->nextPageUrl(), 'education_level='.$code))
                ->assertViewHas('results', fn ($items) => $items->count() === 1 && $items->first()->modality->education_level === $level)
                ->assertViewHas('ongoingGames', fn ($items) => $items->count() === 1 && $items->first()->modality->education_level === $level)
                ->assertViewHas('champions', fn ($items) => $items->count() === 1 && $items->first()['room']->level === $level)
                ->assertViewHas('tournaments', fn ($items) => $items->count() === 1 && $items->first()->modality->education_level === $level)
                ->assertViewHas('rankings', fn ($items) => $items->keys()->all() === [$level])
                ->assertViewHas('rooms', fn ($items) => $items->every(fn ($room) => $room->level === $level))
                ->assertViewHas('modalities', fn ($items) => $items->count() === 1 && $items->first()->education_level === $level);
        }
        $this->get(route('dashsports.public.dashboard'))->assertViewHas('statistics', ['completed' => 2, 'upcoming' => 26, 'ongoing' => 2]);
        $this->getJson(route('dashsports.public.dashboard', ['education_level' => 'invalid']))->assertUnprocessable();
    }

    public function test_public_page_is_accessible_without_login_including_empty_states(): void
    {
        $this->get(route('dashsports.public.dashboard'))->assertOk()->assertSee('Próximos jogos')->assertSee('Últimos resultados')->assertSee('Ranking das salas');
        $this->get(route('dashsports.home'))->assertSee(route('dashsports.public.dashboard'));
        $this->get(route('dashsports.student.login'))->assertSee('Acompanhar interclasse sem login');
    }

    public function test_filters_statuses_rankings_and_private_data(): void
    {
        $a = Room::create(['name' => 'Primeiro ano', 'level' => 'Ensino Médio']);
        $b = Room::create(['name' => 'Segundo ano', 'level' => 'Ensino Médio']);
        $c = Room::create(['name' => 'Sexto ano', 'level' => 'Ensino Fundamental']);
        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'PUBLIC-FUT', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $other = Modality::create(['name' => 'Vôlei', 'identifier' => 'PUBLIC-VOL', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $student = Student::create(['name' => 'Aluno privado', 'email' => 'private@example.test', 'password' => 'secret123', 'access_password' => 'secret123', 'room_id' => $a->id]);
        $attributes = ['modality_id' => $modality->id, 'home_room_id' => $a->id, 'away_room_id' => $b->id];
        $result = Game::create([...$attributes, 'status' => 'finalized', 'home_score' => 3, 'away_score' => 1]);
        $soon = Game::create([...$attributes, 'status' => 'scheduled', 'scheduled_at' => '2026-12-03 10:00']);
        $later = Game::create([...$attributes, 'status' => 'pending']);
        $live = Game::create([...$attributes, 'status' => 'in_progress', 'home_score' => 1, 'away_score' => 0]);
        Game::create([...$attributes, 'status' => 'canceled', 'location' => 'CANCELED PRIVATE']);
        Game::create([...$attributes, 'status' => 'scheduled', 'is_bye' => true]);
        Game::create([...$attributes, 'status' => 'finalized', 'home_score' => null]);
        Game::create([...$attributes, 'modality_id' => $other->id, 'status' => 'scheduled']);
        $tournament = Tournament::create(['modality_id' => $modality->id, 'status' => 'completed']);
        TournamentPlacement::create(['tournament_id' => $tournament->id, 'room_id' => $a->id, 'placement' => 1, 'points' => 10]);
        $url = route('dashsports.public.dashboard', ['room_id' => $a->id, 'modality_id' => $modality->id]);
        $this->get($url)->assertOk()->assertDontSee($student->name)->assertDontSee($student->email)->assertDontSee('secret123')->assertDontSee('CANCELED PRIVATE')
            ->assertViewHas('statistics', ['completed' => 1, 'upcoming' => 2, 'ongoing' => 1])
            ->assertViewHas('upcomingGames', fn ($games) => $games->pluck('id')->all() === [$soon->id, $later->id])
            ->assertViewHas('results', fn ($games) => $games->pluck('id')->all() === [$result->id])
            ->assertViewHas('ongoingGames', fn ($games) => $games->pluck('id')->all() === [$live->id])
            ->assertViewHas('rankings', fn ($rankings) => $rankings->count() === 1 && $rankings->first()->first()['points'] === 10 && $rankings->first()->first()['wins'] === 1);
        $result->update(['status' => 'scheduled']);
        $this->get($url)->assertViewHas('statistics', ['completed' => 0, 'upcoming' => 3, 'ongoing' => 1]);
        $this->get(route('dashsports.public.dashboard', ['modality_id' => $other->id]))
            ->assertViewHas('rankings', fn ($rankings) => $rankings->get('Ensino Médio')->sum('points') === 0);
    }

    public function test_pagination_keeps_filters_and_invalid_filters_are_rejected(): void
    {
        $a = Room::create(['name' => 'A', 'level' => 'Ensino Médio']);
        $b = Room::create(['name' => 'B', 'level' => 'Ensino Médio']);
        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'PAG', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        foreach (range(1, 13) as $i) {
            Game::create(['modality_id' => $modality->id, 'home_room_id' => $a->id, 'away_room_id' => $b->id, 'status' => 'scheduled']);
        }
        $this->get(route('dashsports.public.dashboard', ['room_id' => $a->id]))->assertOk()
            ->assertViewHas('upcomingGames', fn ($games) => $games->count() === 12 && str_contains($games->nextPageUrl(), 'room_id='.$a->id));
        $this->get(route('dashsports.public.dashboard', ['room_id' => $a->id, 'games_page' => 2]))->assertViewHas('upcomingGames', fn ($games) => $games->count() === 1);
        $this->getJson(route('dashsports.public.dashboard', ['room_id' => 99999]))->assertUnprocessable();
    }

    public function test_room_filter_keeps_the_full_bracket_and_tournament_games_appear_in_cards(): void
    {
        $rooms = collect(['A', 'B', 'C', 'D'])->map(fn ($name) => Room::create(['name' => $name, 'level' => 'Ensino Médio']));
        $modality = Modality::create(['name' => 'Basquete', 'identifier' => 'BRACKET-PUBLIC', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $tournament = Tournament::create(['modality_id' => $modality->id, 'status' => 'in_progress']);
        $base = ['modality_id' => $modality->id, 'tournament_id' => $tournament->id];
        $final = Game::create([...$base, 'tournament_round' => 2, 'round_name' => 'Final', 'match_number' => 1, 'status' => 'pending']);
        $bronze = Game::create([...$base, 'tournament_round' => 2, 'round_name' => 'Disputa de 3º lugar', 'match_number' => 2, 'is_third_place' => true, 'status' => 'pending']);
        foreach ([0, 2] as $index) {
            Game::create([...$base, 'tournament_round' => 1, 'round_name' => 'Semifinal', 'match_number' => $index / 2 + 1,
                'home_room_id' => $rooms[$index]->id, 'away_room_id' => $rooms[$index + 1]->id,
                'status' => 'finalized', 'home_score' => 17, 'away_score' => 15, 'winner_room_id' => $rooms[$index]->id,
                'next_game_id' => $final->id, 'next_slot' => $index === 0 ? 'home' : 'away',
                'loser_next_game_id' => $bronze->id, 'loser_next_slot' => $index === 0 ? 'home' : 'away']);
        }
        $other = Tournament::create(['modality_id' => $modality->id, 'status' => 'in_progress']);
        Game::create([...$base, 'tournament_id' => $other->id, 'home_room_id' => $rooms[2]->id, 'away_room_id' => $rooms[3]->id, 'status' => 'scheduled']);

        $this->get(route('dashsports.public.dashboard', ['room_id' => $rooms[0]->id, 'modality_id' => $modality->id]))
            ->assertOk()->assertSee('Chaveamento dos campeonatos')->assertSee('Semifinal')->assertSee('Disputa de 3º lugar')
            ->assertSee('Vencedor: A')->assertSee('Vencedor: C')->assertDontSee('Excluir partida')
            ->assertViewHas('tournaments', fn ($items) => $items->count() === 1 && $items->first()->games->count() === 4)
            ->assertViewHas('statistics', ['completed' => 1, 'upcoming' => 0, 'ongoing' => 0])
            ->assertViewHas('results', fn ($items) => $items->count() === 1);
        $this->get(route('dashsports.public.dashboard'))
            ->assertOk()->assertViewHas('upcomingGames', fn ($items) => $items->total() === 3);
    }

    public function test_champions_follow_final_results_and_filters_even_before_bronze_is_finished(): void
    {
        $a = Room::create(['name' => 'Campeã A', 'level' => 'Ensino Médio']);
        $b = Room::create(['name' => 'Vice B', 'level' => 'Ensino Médio']);
        $outside = Room::create(['name' => 'Outra sala', 'level' => 'Ensino Médio']);
        $modality = Modality::create(['name' => 'Futsal', 'identifier' => 'CHAMP', 'category' => 'Misto', 'education_level' => 'Ensino Médio']);
        $other = Modality::create(['name' => 'Vôlei', 'identifier' => 'OTHER-CHAMP']);
        $tournament = Tournament::create(['modality_id' => $modality->id, 'status' => 'active']);
        $base = ['modality_id' => $modality->id, 'tournament_id' => $tournament->id];
        $final = Game::create([...$base, 'home_room_id' => $a->id, 'away_room_id' => $b->id,
            'round_name' => 'Final', 'status' => 'in_progress', 'home_score' => 2, 'away_score' => 2, 'winner_room_id' => $a->id]);
        Game::create([...$base, 'is_third_place' => true, 'status' => 'pending']);
        $url = route('dashsports.public.dashboard');
        $this->get($url)->assertOk()->assertViewHas('champions', fn ($items) => $items->isEmpty())
            ->assertViewHas('ongoingGames', fn ($items) => $items->pluck('id')->all() === [$final->id]);

        $final->update(['status' => 'finalized']);
        $this->get($url)->assertOk()->assertSee('Campeões por modalidade')
            ->assertSee('Ver chave do campeonato')
            ->assertViewHas('champions', fn ($items) => $items->count() === 1 && $items->first()['room']->id === $a->id)
            ->assertViewHas('results', fn ($items) => $items->pluck('id')->all() === [$final->id]);
        $this->get($url.'?room_id='.$b->id)->assertViewHas('champions', fn ($items) => $items->count() === 1);
        $this->get($url.'?room_id='.$outside->id)->assertViewHas('champions', fn ($items) => $items->isEmpty());
        $this->get($url.'?modality_id='.$other->id)->assertViewHas('champions', fn ($items) => $items->isEmpty());

        $final->update(['status' => 'scheduled']);
        $this->get($url)->assertViewHas('champions', fn ($items) => $items->isEmpty())
            ->assertViewHas('upcomingGames', fn ($items) => $items->contains('id', $final->id));
    }
}
