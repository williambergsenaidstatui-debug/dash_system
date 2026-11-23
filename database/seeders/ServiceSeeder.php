<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['niche' => 'Barbearia', 'name' => 'Sua agenda. No seu ritmo.', 'description' => 'Agendamentos online, apresentação dos seus serviços e contato direto com seus clientes. Uma experiência digital pensada para a rotina da sua barbearia.', 'image_path' => '/computer.jpg'],
            ['niche' => 'Petshop', 'name' => 'Mais cuidado. Menos processos.', 'description' => 'Conecte serviços, atendimento e gestão em um só lugar. Soluções para organizar a rotina do seu petshop e aproximar você de quem confia no seu cuidado.', 'image_path' => '/pets/WhatsApp Image 2026-08-01 at 16.24.14.jpeg'],
            ['niche' => 'Restaurantes', 'name' => 'Uma experiência que dá vontade.', 'description' => 'Cardápios digitais, presença online e integração de pedidos. Tecnologia para levar a experiência do seu restaurante além da mesa.', 'image_path' => '/restaurante1.PNG'],
        ];
        foreach ($services as $order => $service) {
            Service::firstOrCreate(['niche' => $service['niche'], 'name' => $service['name']], $service + ['sort_order' => $order, 'status' => 'published']);
        }
    }
}
