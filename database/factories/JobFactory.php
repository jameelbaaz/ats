<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;



/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Job>
 */
class JobFactory extends Factory
{

    
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */  
    public function definition(): array
    {
        return [
            //
            'user_id'=> User::factory(),
            'title'=> $this->faker->jobTitle(),
            'description'=> $this->faker->paragraph(2, true),
            'salary'=> $this->faker->numberBetween(40000,120000),
            'ctc_lpa'=> $this->faker->randomFloat(1, 3, 75),
            'tags'=>implode(', ',$this->faker->words(3)),
            'job_type'=>$this->faker->randomElement(['Full-time', 'Part-time', 'Contract']),
            'remote'=>$this->faker->boolean(false),
            'requirements'=>$this->faker->sentences(3, true),
            'benefits'=>$this->faker->sentences(3, true),
            'address'=>$this->faker->streetAddress(),
            'city'=>$this->faker->city(),
            'state'=>$this->faker->state(),
            'zipcode'=>$this->faker->postcode(),
            'contact_email'=>$this->faker->safeEmail(),
            'contact_phone'=>$this->faker->phoneNumber(),
            'company_name'=>$this->faker->company(),
            'company_description'=>$this->faker->paragraphs(2, true),
            'company_logo'=>$this->faker->imageUrl(100, 100, 'businee', true, 'logo'),
            'company_website'=>$this->faker->url()
        ];
    }
}
