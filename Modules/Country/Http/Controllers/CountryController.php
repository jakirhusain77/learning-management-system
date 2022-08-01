<?php

namespace Modules\Country\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Country\Http\Resources\CountryResource;
use Modules\Country\Repositories\Interfaces\CountryRepositoryInterface;

class CountryController extends Controller
{
    private CountryRepositoryInterface $countryRepo;

    public function __construct(CountryRepositoryInterface $countryRepo)
    {
        $this->countryRepo = $countryRepo;
    }


    /**
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
       
        return $this->apiResponse($this->countryRepo->getAllCountry());

    }

    /**
     * @return AnonymousResourceCollection
     */
    public function search(): AnonymousResourceCollection
    {
        $collection = $this->countryRepo->searchCountries();
        $collection->filter(function ($item) {
            return $item['id'] !== 99;
        });
        $collection->prepend([
            'id' => 99,
            'short' => 'IN',
            'name' => 'INDIA',
            'common_name' => 'India',
            'phone_code' => 91
        ]);
        return CountryResource::collection(
            $collection->values()->all()
        )->additional([
            'meta' => [
                'total' => $this->countryRepo->countryCount(),
            ]
        ]);
        return $this->apiResponse($collection->values()->all());
    }
}
