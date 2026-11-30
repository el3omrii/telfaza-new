<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use RuntimeException;

class ScraperController extends Controller
{
	private function decrypt(string $payload): array
    {
		$KEY = '43fc9b1a3f854049'; // AES-128 key from the web app
        [$ct, $iv] = explode(':', trim($payload), 2);
        $pt = openssl_decrypt(base64_decode($ct), 'AES-128-CBC', $KEY,
                              OPENSSL_RAW_DATA, base64_decode($iv));
        if ($pt === false) {
            throw new RuntimeException('DramaLive: failed to decrypt response');
        }
        return json_decode($pt, true) ?? [];
    }

	function getDramaliveStreamUrl(string $channelName) {

    	// Exact /glbr URL from your browser capture
    	$GLBR_URL = 'https://re0.highperformanceconnect.shop/redirect/glbr';

	    /**
	     * Channel name => captured glbr request payload (verbatim from devtools).
	     * Add a channel by capturing its /glbr call and adding one line.
	     */
	    $PAYLOADS = [
	        'ws' => 'tM4VlTLZtbfdoD6sbhfaFAcf57+tBTjgroGZTG5B2WWgNCKipbYoSxtTENYKZumc+iPMmCr5NsOHmspdJxjc85jHIjJSDJFCnDbvpkkHmVxVGUqACMf3LRPnHYxkjVWwAwOw+vO5XSnYCdpUyN28EdocCmwaqgOJOsqIJh7XK9lU9sPZft7UGKI2nBiQaXFl9KaW8KNBZCmZs+ijOAHHITgLqCwGPEpBD3NWcuIS7/NUJF30TUWpUgf1kvyuFI3xEIpgqDPXUBfbhoHeQkXXDdz5hiS9Sqx6VgROkhALfwkNyTzgxMj/5EEZpEb2kHi5kLX9hHcz9HtmYtYi7XXFdnitswvwD7pTt1hZAQyHIAXXhvc9DsobxK7xsroRd3Qq+BsfyOE9OCSE4qtypLs3A/4U9naHPRRG4xRu46usuRGGhum79dPVGzM0gwXTgDs3I2jiYYEEqZ3ygxU1ndhQQx9KKUG68GEmP5vJDsZt1TJN8dsDIQAMSdgRm3pV5BsEU/dTYd9TenEuNAr/tTGaOBAtWgPWn2WFCR3qDq97fp4Xkms4An5qVo4q9+0RGoNsUO4Gbpv5zsDckQxyjqOR2g2ENtbyVjyfC5PqM/8GdR8hySvbyJrfEU59n1vW9RfqSmOJargBGvXReYLt3zj3a5xHDlknSWFocaKuz1evWQqIXIzpBqYg2Vw3/W5j7L5OVeWg20n3cwHWKcDlrCpJDksl3yzNVWH4kksHGnRMpCKXCJdRUvnyqZXPT4QjCriooWNFDwg1SyIlZl6+BAvDXMrLekAF5Pf5NE53IFnuZNhynLOXTDrx3NziYrXmRoWF7HTOl4LfOlc3Xw8qXY6uStpNk6E8VuHDrI8vMovZRFQdRc5wnGqR4bhXUlsJxgBRdQ0ksrTKV7tDRY1S80aqh4U2GUMmSmk/0GlDzKoXoY8=:FLDKZgIZVVWkxvvokEA5Ww==',
	        'hiwar' => '5XRaqpzq9M4tInoxp5k/a+igqh/5qCg5PeLP6ZFvoXXV22DtQmyxvSSwQVFnLj8XqpFPJfesQhBSnjMTcPxll0vKySRmLS60IIP+IRHTkWqttotD0Ga0gzON7g5rO03Ab18pJUf8rXqjeH4i4Rb/KFc9FW3JMR4bPtPF2Trhlg81oZNabhFBgLkWYXFmPtx1mTzn5vgVT3RhVY8UbV5DKtnFqD9TFmCyQyH9TiVdjmVMJF0jyBQHN6iQSCQ2j0sK9yuKbkcCgLUXk+fbyGsQh26D6OgS+n64jGW7oix8BYck/F931/ZLuyEJDkF+i99IQjGRFh9UgUrEQcvKim3PjnicoPsjlfA8YtRRClSdNfXyfxL4s9sCttTcQy/INoeaNt/gi8O5Si/t5iqcLgD5/d8Piqwa98PxwAKLivd6npsCWAvYcdoAoXyK/B2pcq2oVMQd/zwXj1L1C8FqbB+oX2et2c2UkQSw5I7fzHe2DBh5eu7Vu9YFCbWJg5E7lgiE7ROmDoKNUiPI5AmXE2oix3rCiuGh/upaexWvE6PIcb6o5bntJ3wcSp3W5GbdOiJmpHv4We5KmlIzWG7rNgDyoglzhhg5PQP4QgxzrdIV3SmFejbf+y+BAFrbJsvgGH5VFYFeQJNwvEbpFLalMWvuW+odbhjFIAZmT++kbHcX/CM+2QAPgX1rEMfUJ9fHd/13Kz4ZU7trpqNPCQiiaZr7ZULKbVKxoFue1vyzC0ilZxbwto918dTqJhDQs0mSdGKOfyXy7g1+9aHRT7I1sT/hv9+J6Omx/MnNgA0xB+nTSN+nmTkNg8kFMSlKIvIbqnSE5Z7DBDBqUu4tAXsEPLRRUka8CFI6mlmlCAraDLv6bHAuk+oX16lWuJQLxt0/RXmz:kLhUKzZ3Fm0RVxBv94/ouQ==',
			'samira' => '/UkKh+ZjkHhF1tw5smlcN5owdY7FogkuB6tyrhrihedR+wtqV+WrtbA3NfWGt4kddX8ruTnGxJyMmwGUxUg6dqsDHG9g+X2Sg2xhRlLt5KI6+A50SdHQmGcANVy1M8HKQmfLDw9/h50GgQ0DE34t2XKpN23BUlfWWn7wwLiRDL4qSWNSKkwpeqJgI5//zXyYmh7y85SbGrWDmQ4Y2g9Iple6HrAq51xC4oapDTTGK4nhGdbTWi3ZSoL3ua3oX5lgC+vG/2ljTfJ7k4eGodNhDAsmCew6kVPq9UiUKnnGxGVEIOjiF+qdXVkJT/MAOq+Am7+97/TQ74mFTfR/4rc5mBkT52N5W97bNt0qZpwfnh+PScjn+uzTs/02YIIEJlKu/sKUuw36WpsTu9XkoBzMRTFz6mSqs/eMOWwfw1nsb9goJhZs3VJJwPMi0Myrteth48fF0zIRsH6uE+7x55D+TjTJDeT6B35YTgQl9XHtVFJdEffdab0Ux5VJNyie9FE+sGanBO287Q4j9B1+rY3UFNca3fMz6wxwA3rW08VPzwSjHFaSasQshqTC3JwhiLh1XiCxbDHvfu/TwlkzWspmpIorvRm7Xtzg4kH8s/nJMcciFseu/gpQjkatlYC2YSuQjA6hZ11b8dmstlGnnNhhOatnxpXNVww9+dIyT7zUctyEwMW/KtQHPbSmPIVKwcF24/wJxoD4FkTI3GjP4S0+lo4Zds/om4ffywMkwYCUz7hNYQKkzVzyz7mrbEkJ8QCVCXU/xZrD+AAiTlydRawSrkhVacHQXC/EstB/1E9ZCNhMqrG3tBWJKQF0+oO4dkK0+M2z5p2/73LJQXKjf3Et/lrmLaCo0Ky4bcPnecpq0yC7mZY0zVHFp/jZ9fLRxFIa:cChYC6b1FOnR/EjMXtLsuQ==',
			'fadjr' => '4F8mWgT5xOzzcNdXnAxYU8gR58Qpy1D7qIjx8F2gQfGuS5Eds1iwaUIiWa3NRerAOuFAfrPjiPL8M4Pfd9asuRhNhrr4/UcqBd5VKemFb7FBXaDPJ40wzRF3Qdn/jHBbPi4YpTTdfcWZM/EdtQ0v4/ozGUzuQIsQsnubbhs9LyouLD9d80BiwsTx5orLGg//ZhE0yPMDnv3L5/12uvna46XkEIrfbPrgcFHxzsvvCmh+1Fglynt87GliqJS1o11i3wxycgtFkAPKgBr1kL8c5QnNAtBTPrvz6WavMLU+72ZdYB6/wHNNkHQ6Xw5S23nlGYE2rYzmpWGOgFBdoG7UEUWlvMaLLxhnDmx53iUKl+rmvHWBbBlXShMraHKPGWa9Dt8wtXLcValGyw6QcRgQwvMQwaU82KWobnQq5nFZaULF/WVyunk96OC8qSEiNLqwqb4l3o1WtFK5Sfnm57ct1shnRLSj8slGGzGcG3lsDLF7sAxZ1BjukSfbIAd+8dIPrKEiGPUO2Cj4MMl61G3BIs/VMR+jYJKcgxQ+SwAESkLQkYZFQi9OwbY6jgzZ2fLQOOwb4RQcajX52CM3prqIM2i78vd5SyTsp/LcRiHnAp6gdt/iot5v+5k0S+OoqbBkjqpa/a9k2SEwxxOjqXGZsFq7naLUxs1N2wcgEddWFHEhtcnKHlpX23Z/ym8FpPINn6M5LXePLDDw8bIzcArsgtDjxfy3oeYs0IK02+DQZ7EXUvU3uMaWZjy/c1fX2Xt3Y1ria/Ln0q1y2v7FHlyktlH+he77EpSucVgZkM00QRHcqRSPgl+dN07yR7KGXcUZwD5J5cYNfRG8+CunWIATxxMIPGmFHM6dzDGw3uS9Tjy9i4Cz/wwI2W2VriiaunEXRvPf3v1vhlxQ7NM68MLHxQ==:3iM3S1sOsnyPHZ6gDPk8tg==',
			'ennahar' => 'wVUcxDxVTLq/2CxeiXyXqGMmUOypVi1omyxcfkHrnyavSSiGo6NWWNlefx8yl1QjlzAk1oOzYDBr1dMUkbRiST6OOzl1JDKFnLlwuR5ukAbY7WWIYhk5sNXMFZ++GMUaf2Rny654c0Tw+agyiU8aO8T5ae28RX837UQot9rqFvWst27CUxFRFpt8bu6nvxZVmwIsg5G+Ztaydnm4Syx8plXukYPvXdR8DHoVq4T5n28hpRo5CYsHVdVrE2wc+e3Y2V2EXJvL+7TfRgIok6SiEBNHPKAppbxOfcNakK5tNlT3t4jMyP8xPGXqKeGi/DVZ/a6NjhjRrNtNkpvI/znHACj0Ank4AvRajmqV5tGoksjZFpyHcepKSpZ0+gjh2YDHfUm1N9FA/JbirvKV33pqPTuRNmhFFhbYI+rXYmNcJDSzmTJXUYS7NIS4y1dC7lSY5k/C+dkuEH94eHpFHT/+1nNgk3X827QShmMq3DoaQScWaboZh0ICzLLjB4eGTapaq0ClaTcsfvb1Gx562/BwQRKm33ZoPJSJcd4xoFGYcgNRAb04/c+qWlbxEuz54p72vpinukTs2o/hNvkLhAw7LZSwxTvHT4Iq0ihvXQtIJ6/9XZdKxxhV5mo7MkgUNNHSJTDM+T9/2Ca7pLMZ54VtU7FU6mlu48N7eEDzVLxPHGEj0WnuZdC8qOG9xP8TgQpSe+Wgn1fg+YttOvGo2TN8QyKI8InN8DGcfYNabzmPOeqVKEeLK0265ucoqIO8vO45Zo6KBojZ6BjmatL8eO0ymnivFgPEWEXJHJxH5SBZkF2GQT4WNStQdkthUQrwnZcnJBZQ56X/SWU0AvtWGR197BMOI4kZi+e4BauFdK0RvAd9WQ6HcsZcAMHUByHJPjaDXmYCxxYFzFSvRcVX1O6J4A==:/13BvIXUBP8UJFJ6lVpMsg==',
            'hannibal' => 'zzLBTyWVsG18UqDz423UikhmO1WU7fStWaMF1K5n2fYcUDZVPYYoaKZYOVeSsLkUbFl2gOiIkuRdM1dfkglmR7ichnUY8SNWmUB3vL7s2TP6DjBIteEjdnWXT83CrtCOfgejxo2XYovZ+2pmVfiQetD7uSZKeLmmqQ8upoVW7AsjgCJoTotF7dNGfJJSpv+lcxjeWdGLLNJampkiTHWdP4I408UbsmQfiyX0XY4wyXeNLHU+7t5ClzcdtFPQm3kcCyHxSoObrcP2leYdLoDGQRCWhPv73M2/FuiP17D7Vmrz6aS7K4fk0cZBCwy6lOcXcT6yM+TMFnTHvh8Tk/lGeauvfY1//7o2HEYtm18KfVyaXTWhrvZAQ6yg7oiazI+BYsNDb0CFXbPMzIy69h4Q5zPlE2X16H0+AB2w6OwgKFC83CPWW9OKrsNdiyxMKxHtbnkkswyiT36HcP1WvR5oiiWnobhgcpNX3TW4eKiU8H5E6HZAaVdRt8qyuzIH8YP4moln2onsePOvIGBCRr2KSMMJ42t1hmnB3kr7N+LiAmkn3INVV/hT42oLBF97B18XTYjvzyQgYv0+SQ3RhqG2WFeZ8H0XpYef5Ul3AX30kELKwrtsW4ioMEWT60kiVYBRvF+lX1ZasQdDWNPWMb4GukC+l3UUZ24aKmomZVToSV/Z11aRowRHj6XtodeoK+X07zupx4MU2Nb0HcmT5aRlhKgQT3hipRgl/ly7ldYj7CgyQt1AwCo6D8vSGa5yBJUcUIpKc9ml/c+TqgMB13wfpQ3CP60VmjamfA2pJcquwRKUtomEEoqmOucrlg+GQKOVGRK2bWww6Uys1vjTudvDI2ZGzWM3Hr/QD2HcZOY1rtagw9futsyDzikHPd8SqFSq:jejOiAqITWcS7KWL+9lhsw==',
            'zee' => 'EUE4NoJDIX6UB7z2EUVcUria3hUChRuyiCCgybfPBKZ7cwHE7paghJ5l6aqx2x7nov5YCIRF/kT+mvNU8Pp+N5YciNQmU8TcGFC8oWxLQ0v68Ma9djlB55xiIBnoaNuKbkVCKMKCoVa9ozcP6LylQpxIwrVCBVOTiIcv2QHb4kuGTtyB5+Fo6XI7X20r5aeq9uDOL2VbWArONOy08FVUcXxZXV4Kw88TrYQpTWwsL0aw4b+JecQwVLRVxTzj/TgUcJyoqYdw49ccJa6L1UjbifC4K0vmOJyn4YILzTdEvwKluPQBJM5qCk/I1r0D2moFZVH9Fr7rbaEWbm+dTLZFXhtsCYr7F9gJ57lzHt3Qw+B0/hZgHWVxWw+blO/j2RMuYBqWtQdXsYNFxdTeUYI7xazZ3mWIniG+c5G8kzuZbaW/bI9y4aceepDpBewRFy48NqbkoJ3CXIparR7CBobgeLYQJ1VV0ZGmnXB8TDNJKOwvqvkv1hUTJtf2a0DJzoC5Hhs16OB3kjp+6oqKotjtXs3H5BuxsxUuK0MJaq4QI7NOTg54KVHro2Qa21045B/+yzYYo8yWfZtCLdVWaC0zCrs1Q6WCzoEhg1m8oCAjka+5F4NGMlCkORwu+E3RbEF044DX6jAqXy7ZgxVzVVQ61SaFEQ/Ed1k2rbB1VTuJqJGMuVIjyOTTSRsfJPjxsXhIprUOCIBOZ49C7qVlug8tKaeDaEcbEtbvi/8vHwrssOhEfZJ1d11RaLVaWIV88Dds8SCrIIBadZAYvG0QjDMqs1vlWYGscWqAr1HxWuJNiQSP/vwH0dqlSrQZeGQ/MWizRQ/J8A9ryGZkw4FhjsgxqUJ4l8gNyHoV4HObiX49URcZqZOxuuIthrSf6VWKGoyZ:mUXKm8dJTkMQduzA7LY4MQ==',
            'wat2' => 'Pet/NXrzblghnZlIX8tZazxBEBOkOArWJpUSGeRvwM51eDR85lxZWGohKCa4+/jjOzMEMwFqvkov+G9CoOFtPPbNk1idfiwLF+bntJXFYhCJZ6VyHjed0iCiTLnBXLbMpSs2lEntAr3d8/BKAIqAUO7daSAyFXn4E1pV6AYS2sHR70EJreZwDbK05VpIGBLRpaFVHaKYYSq993za2xAwQVb5LfY/4ApU8JzfNsmW18RFBCHn/uTGc6CaHycghj/b9Dg0HOCxT8Dk/umqY0cON0JcBii52WWZGvyzH7c7kb+ZO+BElhqqCWYcCCTyBnbDY+QVxGUc1np5GWzXHlFdCSH/cy8PRsEaDmviAf0y2u+9QfTc/wyksCTw2RO4i3PSsxwcNQcQeWaYR5sMMIah+dK42fqOENG3JR4We0ZGlRYJWjlD4oIeoCa+bBkMW1Xob3ioCjIgO8O77Mi+5L+d4ocR/bcYjFWge/3aLsU9EtHzO4NnveEpPPUYIaXe//90fdHnC1gCWUpFKTMz/sxS8k/ORwaDup0PG++fg367GtsrA/sEvUQTRdHopzelaxs4aKHU3U5FVAitGVmzWOlNbYoVKhlT29Uzw/SaxRsHU5smQrudgl1gEZCdeU7UGXRS41+ZA0DfIiLOWIKoI32TEtUpvyD+Ajq0IYhHXdyR1/cdGFbNdT4wx2fWHU+jpfscGaOIPOEf0N6lReweZvoQucTwVepQyFHKv2T2uaFt7vqCJZjyD3UF0DwqpBtjvvxFzSTIgZeuZ+iEa6ykCvqlISlcGRnSz+erZYZHUwO5l+Nijb6vuUs4wWB0TVKMFVh1ZoYEfA18eHEoRqKJXevahcy5GlIbPDurWEEWHqLIsWDCZVo8oof4BBtb/vL7m/Hw17AWvHPE24ZX7gVnOSZouQ==:1ihQ6FxvzTpQUkQJ7/ertA==',
            'wat1' => 'b4V8Rw1SbZT/4G0XmsWoyuigXuGCpeGisD56bPlDOjqq4JfENvg/8hMOuUY0prN355U/R/K7uzONxGt2W/i6+GqMeKpKl92FA9lg4MDoZXnUf7mjUUdU0gsy18Q4xqQ5flQE+N6dqa5b9+pZjYwMTN4f66sXDXluUsOV3cKZgoYqH1aCQLENaGYzvnXnkv4kyM8MEgVo9X6gK4oIg+QhipUI0mbyPqLQsc9rUskWdt/3Pnxqb6MFG8AhXjyOPT1/I1fGy2886vd+riwtxmujwswMmvJXvr16ezlE6PbHWROG+MBqCr5HfTDaskQoJjmiWLBRXoPIyUCWtzczsfGQxQPEpfV1u0Kk2TIEd3QHVyMCGJbHxrRYrC+wSd3sZawgxhSt1k5Kqtz++e+T/vUeozMJXrpCcLo4m3ZaOYTd8Z9k3mmZOia2qMScVv8+soq5H8ACb8S/q06ZlRmre6NO3E9IHA6vt5cSUAz5OeUWZT7242DtVJ7/49wswvj/5YDAbgIF6HMAOF8om55GAR+4YH5Sb9E6+cr83RQlVZggx025m0Qghgg8AYqIMSaPES11k08v4ojtsQe8F2dlpFRz3YMDkrI6DzbyceF4OVx0NXUMXTOa4JFmui5qcGaCULPAnCc0ivcdzKpFjNmmad/tThRnb5agXFjNLfkG0RZvyYJvnypjFuZUhscEKE/35iBn52PTLqLpyfJ53GZFQXI0r0+wvzwbhT1NdsPmM8L2uk6lfM1JeM0paBWBBXAQf5I1i8ZaaQkufIs1u8q2Y8gYg1iHzd0aI6nh3FSCV+32NO5gMy7Ik/HkRSKO32H3E/0ynLfPagOxqWeGM9O79a2S+ggdmA8a0FiHg5lGWMAYASRkklLjSX1JvLjVaWrnk4Y/86y5qeLUuTwJU/GRTwFUjg==:pXKHbPF2a2qoXoZyTfqD/Q==',
            'jeem' => '8TMPr1s4YVAbnIYzUMK4ANVyntSKzBYhNsgwY4l6dKDRuP9x0Na8vAypq0pIwaR/Adwrt3/oEB2ChGZWaFHXkBW82I0UuNCLTDEIpu2rwAeY2ffk5LDx7v4HDAScoMTcC+zTkA8PybsqESeJfa9r8rZ+tiFu4vz2VCp/kxVTvVOapf7AMSkIzQUkDjBzWwj3pEHG+xQmKlbCUn40xWmC4cFWgJuLA1ghKE3VGdagXkh3efWn6J4XlMCdlMwGHX07exvz8+M/iRCZae0HH5tLjeP1/Egnc04msbkOjhm3tMbGsa1o0RZJCE7LWfrWN/e+jd22STBPlDpL15uYvO5rO/eC+UmzYV9uxOFl6fWdUS9TjkY7kNLsWTmSYAZsA7Tf49dpXmc0FNQkToNAxwmYV/aeB+K1dTAeE3ZmD+hVmEolfiAYG8ruegg4fAZ0cb5aUVevA4YoGhbadAxGkqZxyhp3tRnLwRzYS4mYC1yzflOVf52INWBwQmaj7rqnRcO99dkWSV42cvIuGYF5ORaIw5VAghTOnkXMC9aaJ3Ep6RzClzimNgLyl/8b59jtqBishwHYPDw8zcTpMm3DYjF8HLAMeam2c2xEHkN+wk1hb0mRH38+n8YgJowwJz/EAYL3AL9k/f/krRJXu6+qkDl/EpZGc/z0PlXIcSsYHTac3UEdMCzBkznduJgzXT7xbeV7011r3aNGp6yiw7JvdM2LW5ZFItDWIN8vPlWwjxY6wtwoldrgEfwS210lPq21krhAZ9py07skDQVELrEzrwjNGEtVzavbCa+PwJel2MCTw/9E64kPAM2yxhNq8s1Z7RyXbaez6o1tLCoYIHtI6cnlMOpCJAZEwomRD2h5hdCJW6UyfN/4PUPRGzWHcvpHMG7Q:cM+x1Fd7YHyuDRUqVxiI3w==',
            'heddaf' => 'T7+fDckYodl7EbCpZ0EtUHOpFoI21zi+NB0no70I+vm8F9ERvuQyn0lxAzXvsNsg2XlphO09xjkCavg6DM1/xSNpIDt1mr4E+iL/4KNViwA4z+WphWqaI8pqqT6nz/R5J4ycyFNmHzt6aCERU4Rma/JWtaYo+i0z11fIw8Ld0eOKVTbikqKBCd3qV2idATolIsDRwuBNLy5aNAO6wWOl6eY3s8ssC2yzfV3/dSUjoWgt2KvDp3TjKedWaG/GYy0xHpRpF8UTwYjTEAZydWeJRjbANaau7D2lfA6vU+31PmwpLIowfCY5GfuRYulsLD9CP2BJqaBAg7AKqGcu1eoceds6c8qhAx+accCtmtaccv4SPhMHZSGDPQHcN//tCp2eecy5aD2s/8/rSvwu1dTkX2wxNBlI0gPB0pYyLZ73uR3abeVUH2cMR3ZxnCJZ5AuHNy+UhXk60GczQcwdLqlcjx053CdisanX+0M7gT6GFkmareOKhbbs/RP9YgMkUkyXbOAQ0sHOm99ZP2QEvDPLc35TYkn4tFY6x/4rmKDPzjW882W/pmrsHbXN7hl0bs++6WC9El8S1fDUtxx+cA/QgfVmUIM1Z9YXACBWjFpJV+sRhNceJyY3y0c9I42TD1OoeXfQQ9SQG07/0dsKfYcdNmFzDJVGf0RZNRsNtf82BhUUG20w0QdDdg8UmWh4ly7B4uKfJ52QR7MAYaSFdqO7Zh4FowdhQCX67v1zmvJNDSuJjvkImrrLjU8vUC0haz8f7uB99wlWXvyjFx7pUpRVXAXD2LwwlYL+XKr2FPiSNHXE1czEO/tDgtdUNle6idWFXuLoc6uxRPp4LWuSI4aiDnE0jYjeDVFJeOka33tYbFE2lamAT824eMDZpBu7bqsMe5TC7O8r9rSduH5FrwTn8w==:OJJZrptaAF7XEECcWakuoQ==',
            'nessma' => 'cQPwX6Xv/4hoR9YLGlmgt/2xM0HyaAjbMoJk5QcdDt/u3yjH88Y4YU05AKB380KSxPzU+Nm0gnQW1uqDV40uk1ngmFHHBp6MH4WNrU6OE3OGqlufqUpjmtHE5Vw5m/G2FvFWNBwIOnp2/dXkMEFmJ0iFY+7R2A2OMsoLiY+AlPMnNGeA1/UysvL9AXPfJt2+PPj0HGg3OMjZH5hPZmQucJ2CeZ/cuyh55dNBDXkGCsivNdygB26Hl9oHU7iLwgcRwgtW/oluZuwfM6jB6G0AtKENm+yQTJDufQUNJOdUO4ZdpElUsx8luslHrV7s5Fwa9642eE/mpDCTds+/YJgIqqMzc9WwTN1fXZgjbNSXOG98+QMMpVs2EbIn0TtfPjMKehhKqGOYZRchgzEAIB7dD+uGh8iHuQsUa4kt2iRWcAeGnfqlbmCOR9upwkSMKyaUljtv9Izl5lgH/PqDbd55UxPzx8K3ABXgNnCjy9acSJ/b0n+62z6q/80cXMlGQiJokN6S0c0Ka75LMyHCDAw6rcQKNi4PHUhyOQlJCpZ2KphRewZUhv8I1ZTeo5kr/K9axDhQ9+s2wC6KlIxPQTRw3uiH87x7nt/a6V7Jjua6O4miutHtuXS2gQr811znUU+olIC+bD3+kSlFOqFR4CMRjZ7auoUMeGWQENkYHYW5v4SkxY3uCPJvQ8UL02uoDsgsotqYeIOCPPoKPZb1oX6fuF/oTpe99xX28sJ+sDEYpB0iiuZu2WBuXutubujqb30sVWhWom3Zzee2P5pWg5CHPCet//CvTy+uo8cxwfFwLC+BKmBoxfEYug71V8Cu7N6PRH/ut2kHPb/14TUBT82XHYJs/hFVDvfj7q5cGz7qUkUFzgbKE7J6Q7u7C6G+S2Uu:kNPa6v6G8hrdyMngU0ej8w==',
            'cbcd' => 'wWxBQdxMAJEvyDRIt+gqrSuAJ338ZpAM3EnGfhezEVx237EobLokL1drhkVsUPSpDWusTdkXw4aTyn5UFILnU4SEhWQPeIovsH1R4+M398PSfSor8G4nE6xWdGHnAn/UQqXIvbIfKQkO39giBlzMgd8tpYU+kgrSdpq6UgIrktpeWdEdn6uv/f2TpgpJFYRR9QOtcMN8KuzlbtiPE6Al3Ca93W6woi05QXVOH6FLMDwLPGhuhH/sTUSz22KLs5QxJyB75Q7XURMMZMCmGlsFDF0y1fgDXTFDBZZd1nGJDPGN1FPqqnjbdmwajlkx9ZmEosvLGT7+1/FNiwHQoNYIsMT2KTgHScTpHwlgD5/l0rhf/O3D0tCpeYGk50NNoOVcwfcIWpREXXcNt83qLkZKDmU9kgR8b2jNJbC4rBd06GXakPsLY7303xYnc8f7WrvQ2xIAGtYKbg21obh0O1O27KGMBplM/4fUNHjl9//oedBc6+TxK3pbk+w7QFvXEpNUT5a8hQedHpHNDw32PqjTrYktbFIvIAxF4Xkngd+q2kEy9GApLQ5h9BwbPY3ZThXB0689MdZKBXb81VQrOEfwECxkp66kkS6UfEO/cPTLmjhl6Vk/e2l79SZIwkPFOZTuCzS7qUInh11N8NJA+HbeWkiGSB4bp08rzOLx9m3VQ4UvhJK5gpUbKtTKdAe9Ex+tfnb4WbW9OeWQWeAnOFz4BifaXi3g6xESJhTQKe54ur6+zlapg3NsMylbhXy8rYf6P/a6IjsEhZIP8V3cvZBJilsgNZCiAaq6/CxfGSxzLRF3ELTntzMoCFhdvziNpY8+Y4ypt2/mjgj1+mE6MMtlajCRZAJXdlNDqtaQdWj2MSzjh/wFVVDJDFsFwtLG/hhz:NQuwljkWf0qQCHK3gin/9Q==',
            'onsp1' => 'ovhdmiXTIHvat7+7J91sAVl1NX/gx1bGYDlIgkic65nkSYRvSVKBtw32D0VfCrJoDZWMsxh3muFZIS4gworcUipWrupwpuETsVrinKuBVGgbycFwuqujpdqztC+0UDsCY1vQXalafxc+PKwMNJpsB6qWOc+iZNFrlJNXloGEUEuN1KPHTgZwrUP5laSFnjh4T4B86Ju35ySVmhqvsQ7JoeNXIlTtTZ28KOjV1wJWQxzi7dXVwNoqG/UFzo32i9BD31GNjqnczGiaQMOZU/+eMsd1z8lrc161XSydv9BYrmGFUOLCSDK0eJaLASkPi2piWzRKoRCN0vQOOVM622IJ6xuF7kcKOVf/bLMqJJ4xlj+rF7EJL7f/Zx393rwcwsyGxNdxGRCKt15qQWLojoe/3Guk5XXkLahwL0CcHg/tVYJuPIAIOgAlGMIOgDDjzUdTFyh/eG+vgRvvmm4dXGFKVQW9/EvIrYD7MHTgDRrpcfLQDzsNBX6h9/nDSSO6fLvACTNl3XeINoOWHD3qdge4IEypLDcVYqq1+mnHHPOZPDkcgno2pNvPooxALKXdXOB8DMNO+yBpfoYtvQldLbhaZo1h8xRU224rxT+Gmk8vjXb5lEiJdFvNEF6fZn9N1UvgncAnH9xcRPgNLZi+CLHm3ADue2VAsFFdVDjzofJPT6HF7wTI4gqZ3pkVtg1lKORhf7sUI+0ZZwlFKCeO8vZE93AULlxQMTWryLDeuCZ5ITZfXwVw951gy9pWRfCvpAd0tBaTN46035vKwKBzAygTin7Ji+SJjKjd649sBw5bO2jxjGOD4Ww3SuVaksXhFp7iBCug+/6VU0FaC8nSeZFfkJxdA6slEL+1pUo0wdvVlyE=:4iEUR3rb0UIZ8u6/ani8EA==',
            'hayah' => 'N6cuFBsrGONJis4sSDDKco7tO1lll6gghxLZZLDns6ukYYMAWDpWDkO52yDpOxCuzPFIlcNhIauX+xPLIjr781y5t3ix2mhqIWyLGQEnW8NPFnYPGlORhZDRckG2kCbdHxd5rq94CxH/N+Hu33k+A29UXqBhJ6F67/rGu/+5Ks6PoCscvj+d/j80EPoxeLeRv+gB2MAcQCGJP7nluoIWa1dedrWkt8dlVUKvBmeZn+SGl6A4VcF/OkPEuvLIo0Ko6+AAcaooZ4Eq2qq3zfNlXG8svol+ap1M5SkVo0+5YLAuJFBWQNftIP37c5QUop9vKRMVS6M33SDOdC9y+0a0UNp6cisn6J3eAeJa53jHYVMNsZjsieUeQpVrO6KhLRUWKc5j2DqNddyU1LvXs8EQabju/Ci4+E84jD15aVCy3OEE0PbuxEQwFg5BO2GE2n7GKLEVESzqKy0L9+64VcxxtKlnHi4r9VQRKFU/WMvsW4vIWB0z6fUek0pebjd9LkfGK7x5/hrtKsJrN7BxTTlgk7M82uWsqVgfWhLVfR5+A91OclzReN2a3QAeS4M3c8ZXK4Kc8rHHQEFTNwWghJ6zKU5+dPB/g/CGTrvX3+GYy2SsntyOdPBLB/jmlXMFOnjKBASaizAOE+/1lmA5HGFdLGKbZKKj0fsySNxSq5B227k2oDxa1+EFtRb+6EZtVB3obUvEuqcx4AkrCDQIVTf3aYo6xvo0wHUKM9WwidX17CerWD0IPhQbadRTctKc2OP6Mc40Aa2669ssVFRU8qIHfsyGGUAYnsC7M1fMhI2MrQhB0/qIHL6DisLTiVxh+VHmBI1SuHLMPD2VJrK9dPF+NKeplJduKCjLcL0rQLt1q+eks4QyzvIB+plzshN4dyoU:ODyVsuzwIeOmUTrommdhUg==',
            'lbci' => 'f/v+h4ItZpEvwiS/qWIkdgS3yOV1QppGFSjUuxDQ0JFFBCOtYY3v+lPjTpJTqxiw222TxijrpXBIO06wvDSwFE38jo17IjoNDfLHAM2zwLgvlD0IFqB1Kn2dkPy65YWuSFqdHx1XnFD6ztUNzLi1XXLnBktznvSs6eqqoY37tvmXFExnFGhBkBYTLd45RiqyCU3q+QW1gev+OHnHoUzWlIX8ARzy6NrWOiF0TrrJwNXWRZKtE/ZbSeUSluHs2Bfek4ibIqyO3udz5MvoBUDvl54tPavW+A3gWd1EHc6EY5iY+g+WU8Ho3FCdl1VAotU+irr2+Xmws7wwP1PmJcRbvUjm84GWDr2s77eBG/TBUU/eteQ5I2xDPEp8QQGijt0r6tyJQMJPus9Nl2WRaGbbZST8k4xtSJLBnr9gpWoVVu6JbahadjdVJE7eH/HAaocQxRJKDM+1LgXHhn8vMHNyCOm+OekZlS3JqX9bxXW5hpFjmocrFB9ojtcwaH7sbAYc4xHOVmhSQvm8peab79PiQuGYelmpsgr8QdJQiWf/5rLvSECBxOBdt1xmpNPmB72Q5rCOEodsdj1HsSV6Q4UzCZJnOxwMGo0uguZPZtShF5ebMTJfXp3XWE++0QlP1OmHNwqUR+m77NYdqX6cpqaBfQHubTL7fIPTbHs7jSpG1mCAedaZBdrTU18OnOazgfL4pa1wYsDTJRVhMJ5pIwpNK6NT8E26kPCWSlw/KpdXTyeVH8BzMr9qV39LGSKB3yV2ViO8CwlQURGW/BJ5WXrAxHKEQaJ68U4/5ZAbYjppPk7QCR17Q9VANSGtvz/1sPIr2Vfsy1x3vRiJNLUyF0Nb8XJIeijxZWFl0/awEup9CQX4deYx8XOHV5+CQdoQr2O3:HdeptNKn5ssC0Pat7N71/Q==',
            'lb2' => '0pYLlKgIfHnCjsfU8aXBd8TynHY5LZqejEJisTVYDIcAnjIzruczF1c2lAAeHl3EOb7Gljt7NeBjz7sKZohxdXZ1Fk1vqPnD3JPW4zyvPgSiZMxF6vwl4TQH8yheHAuOQSiJR6B6+2fnrTQpB2UYn1Kts/swW7TjWHE+m0LQUDswbrKcE5KrYpofweuMCBu4jf0EaXJDTkUrCnp9rRmIjflp0PTk0zYRluPPb2+PdsIoavj71t1miHsbdULdeq64k0/MJq61JTvaxj9ILCwn1XSwW5avUHOIddHwtfHcqy1tKpu6k21q9Ip0U5SPZBmw5F1TyZld3VvnC1RclTQd8KezaPS+bKXqGowf+Z7/Law6V5+mLjsZLpBTlkEBWtRZa/ltonWz7rgzRID3Hu0Pv9ALw8BRvvXSoBZzu+4GFKBLS4qnfTZKpUBe/J57XAJoyxBCcrIQq+7lKYhCbsR81JyHoEKdP55iOqk03eWt+EfWaLrlg4bi3LjipNPcAzYC481+R/1nYP6MRY3U8o4IWgG0264Px7buyJXbvvZnQknAr9qBWPuhm2JwzOh5NRXMWk6JfIlbukVMjvyS7zqQ8SAzRH8hCt1bdc/yebCU6i7ojo0onfQ/sL4k/JUVCM+qbBMUhNDLAB4ThtOF/6o0SEk1NMw4LcL1lATZz4s+HtMpYBoVxKnixdPcfCWVZb7WRcBmKWRGwb/M3/NDiYXnP+9JtMugKrLLog7vQ34fT4nDUb4XjpZgx+Nhl9ViTPwjkAs7wE5+2epNaIYr6iG8hcWXrz8ujx76xSQW9ldjgQGnxzg+k+iPcMQLrOZAl0Rqq4q6eUFxfu4+LdST3fw5jMa3rsyR6aHUFhyaHGkpdV2Zm3fbkmQN+9hN2rqLvPVa:h5rQlIq3u+t9iJiO3Y+pcw==',
            'kass1' => 'AiqJiTNIUtuP51aRF/jmT+u2yZrYtx9ezRGmbGFdFzLuaU8JENyDdSoxxmjBUhuIK/X4yPTzw4BeGAL9ZUHbFrcke+1Xi9zDuo9OLzSUq7sT+fy1vYEqePafsgNKuibhW3GHcuTF9KmTCASt/g9WPMVxrbGHzCIkoY3vdaxkJc6J21619tBcdm2KswV2jU+QwE7e6sGG1pZ484fSOJiGO08XSbtPqr2ntuTkfVfW23oP3bzEF8NjZzSaKXWEdchsmzguLXEXSiXHkFCOjbi1y9gDFwyPA4j4xFwF091vuJMDFgq1DVFPVBiGrC18wrtd6zPJmMyiNke8Hkho7IKHD9y2AnpBWwrDHUyjjBi9DgOV+30u4SfOAvwY+xxciWi9BsTg1bFJrTuafTwzMyjtDafgOB/CPADZUTV3u7ona75YrM/uDZ1M3AGhIzlyq/PqdrkSy9vJbqKrxY9AfW1bl/z6xTdrWF1c6s0F2Lb7OIMOoQTcP3++BQ6pN82fDyQl7VdDjRx7arJo8JzyrK7q02+AsjeKL27iRh80UiRSdE8FH7KX7w6IX/1Ef/ER3a3WiZVZI9U0W6X9FxJUjtuRPQqZZve6Tir9ek+dASWmyx38RJ+z3d5GvIX+PVFDLvtca5pY3ZdQNn3DVFoHxiNJMkv7lWojXXqT6o7PlmGgOE6ekZmyZJcC1S+vOXZdzrmq5KSjow11vbcDNJ4GAwd+IOhqyqUauHluOACh6RRsvzY7V1aVQGwcPSdUF/Jc+gKxS2HR+w3pRxHHr8IGljV3nKpF41t0No+wxDURWNmYDntEV+W35XKMyH4SxH2TD0qNKjve2gy27T5YOqIsHuU0ELViZxKh/0Svo3/sZNJ//uk=:k+POkCyTm2Q//4q/XYoarA==',
		];
		$payload = $PAYLOADS[$channelName]
            ?? throw new InvalidArgumentException("DramaLive: unknown channel '{$channelName}'");

        $response = Http::withHeaders(['Content-Type' => 'text/plain', 'Accept' => '*/*', 'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/155.0.0.0 Safari/537.36'])
            ->withBody($payload, 'text/plain')
            ->post($GLBR_URL);

        if (!$response->successful()) {
            throw new RuntimeException("DramaLive: glbr HTTP {$response->status()} for '{$channelName}'");
        }
		$data = $this->decrypt($response->body())['data'] ?? [];

        // agent "advanced": data.url is a JSON string with the real stream config
        $cfg = json_decode($data['url'] ?? '', true);
        if (!is_array($cfg)) {
            return response($data['url'], 200, ['Content-Type' => 'text/plain', 'X-Manifest-URL' => $data['url']]);
        }

		return response($cfg['url'], 200, ['Content-Type' => 'text/plain', 'X-Manifest-URL' => $cfg['url']]);
	}
    function getGlwizStreamUrl(string $channelName)
    {
        if (empty($channelName)) {
            return response('Channel name is required.', 400);
        }
        $url = 'https://www.glwiz.com/Pages/Player/Ajax.aspx';

        // Query parameters from the cURL request
        $queryParams = [
            'action' => 'getStreamURL',
            'ClusterName' => 'zixi-hls-box-GLTurk',
            'RecType' => 4,
            'itemName' => $channelName . "_HD",
            'ScreenMode' => 0,
        ];

        // Headers from the cURL request (-H)
        $headers = [
            'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'accept-language' => 'fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7,ar;q=0.6',
            'cache-control' => 'max-age=0',
            'priority' => 'u=0, i',
            'sec-ch-ua' => '"Not;A=Brand";v="8", "Chromium";v="150", "Google Chrome";v="150"',
            'sec-ch-ua-mobile' => '?0',
            'sec-ch-ua-platform' => '"Windows"',
            'sec-fetch-dest' => 'document',
            'sec-fetch-mode' => 'navigate',
            'sec-fetch-site' => 'none',
            'sec-fetch-user' => '?1',
            'upgrade-insecure-requests' => '1',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36',
        ];

        // Cookies from the cURL request (-b)
        $cookies = [
            'ASP.NET_SessionId' => 'tc2zfkduh3wgli2bggqpr2hi', 
            'SelectedPackage' => 'Farsi', 
            'ISOCode' => 'FA-EN', 
            'LanguageCode' => 'EN', 
            'PackageCode' => 'FA', 
            'SelectedLanguage' => 'SecondLanguage'
        ];
		$body = Cache::remember("glwiz:$channelName", 3600, function () use ($headers, $cookies, $url, $queryParams) {
	        // Reactivate session ID cookie if it has expired
	        Http::withHeaders($headers)->withCookies($cookies, 'www.glwiz.com')
	            ->get('https://www.glwiz.com/Pages/Player/Player.aspx');
	
	        // Send the request
	        $response = Http::withHeaders($headers)
	            ->withCookies($cookies, 'www.glwiz.com')
	            ->get($url, $queryParams);
			return $response->body();
		});
        // The response is JSON formatted but sent with a text/html content type.
        // We manually decode the body to extract the array.
        $data = json_decode($body, true);
		
        // Check if decoding was successful and the 'resp' key exists
        if (json_last_error() === JSON_ERROR_NONE && isset($data['resp'])) {
            $streamUrl = $data['resp'];

            // Use regex to insert "_HD" right before the ".m3u8" part
            // It looks ahead for ".m3u8" followed by either a "?" (query string) or the end of the string
            $streamUrl = preg_replace('/(?=\.m3u8(?:\?|$))/', '_HD', $streamUrl);

            // Return just the modified stream URL as a plain text response
            return response($streamUrl, 200, ['Content-Type' => 'text/plain', 'X-Manifest-URL' => $streamUrl]);
        }

        // Fallback if the API changes or the session cookie expires
        return response('Failed to fetch or parse stream URL.', 500);
    }
    function getSaudiaStreamUrl(string $channelName)
    {
        if (empty($channelName)) {
            return response('Channel name is required.', 400);
        }
        $url = "https://aloula.faulio.com/api/v1.1/channels/$channelName/player";

        // Headers from the cURL request (-H)
        $headers = [
            'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'accept-language' => 'fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7,ar;q=0.6',
            'cache-control' => 'max-age=0',
            'priority' => 'u=0, i',
			"Origin" => "https://aloula.sba.sa",
            "Referer" => "https://aloula.sba.sa/",
            'sec-ch-ua' => '"Not;A=Brand";v="8", "Chromium";v="150", "Google Chrome";v="150"',
            'sec-ch-ua-mobile' => '?0',
            'sec-ch-ua-platform' => '"Windows"',
            'sec-fetch-dest' => 'document',
            'sec-fetch-mode' => 'navigate',
            'sec-fetch-site' => 'none',
            'sec-fetch-user' => '?1',
            'upgrade-insecure-requests' => '1',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36',
        ];

        // Send the request
        $response = Http::withHeaders($headers)
            ->get($url);
		
        // The response is JSON formatted but sent with a text/html content type.
        // We manually decode the body to extract the array.
        $data = json_decode($response->body(), true);
        // Check if decoding was successful and the 'resp' key exists
        if (json_last_error() === JSON_ERROR_NONE) {
            $stream_url = $data['streams']['hls'];
            if ($stream_url)
                return response()->json(["stream_url" => $stream_url], 200, ['X-Manifest-URL' => $stream_url]);
        }

        // Fallback if the API changes or the session cookie expires
        return response('Failed to fetch or parse stream URL.', 500);
    }

    function getSumariaStreamUrl()
    {
        $url = 'https://www.alsumaria.tv/Live/video';

        // Headers from the cURL request (-H)
        $headers = [
            'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'accept-language' => 'fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7,ar;q=0.6',
            'cache-control' => 'max-age=0',
            'priority' => 'u=0, i',
            'sec-ch-ua' => '"Not;A=Brand";v="8", "Chromium";v="150", "Google Chrome";v="150"',
            'referer' => 'https://www.alsumaria.tv/',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36',
        ];

        // Cookies from the cURL request (-b)
        $cookies = [
            'ASP.NET_SessionId' => 'z2mguhsm30dg22nbdugggeam', 
            'otmDataFrontend' => 'clsGlobals_LanguageID=1',
        ];
		//$stream_url = Cache::remember("sumaria", 3600, function () use ($headers, $cookies, $url) {
	        // Reactivate session ID cookie if it has expired
	        Http::withHeaders($headers)->withCookies($cookies, 'www.alsumaria.tv')
	            ->get('https://www.alsumaria.tv/');
	
	        // Send the request
	        $response = Http::withHeaders($headers)
	            ->withCookies($cookies, 'www.alsumaria.tv')
	            ->get($url);
            // preg_match
            $matches = [];
            $match = preg_match_all('/file: "(.*)"/', $response->body(), $matches);
			$stream_url = $matches[1][0];
        if ($stream_url)
            return response()->json(["stream_url" => $stream_url]);

        // Fallback if the API changes or the session cookie expires
        return response('Failed to fetch or parse stream URL.', 500);
    }

    function getAlkassStreamUrl(int $channelName)
    {
        if (empty($channelName)) {
            return response('Channel name is required.', 400);
        }
        $url = 'https://shoofapi.alkass.net/Shoof/liveV3.php';

        // Headers from the cURL request (-H)
        $headers = [
            'accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'accept-language' => 'fr-FR,fr;q=0.9,en-US;q=0.8,en;q=0.7,ar;q=0.6',
            'authorization' => 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJuYW1laWQiOiIxMzcwMjMwIiwibmJmIjoxNzg3Njk3NzgzLCJleHAiOjE4MDMyNDk3ODMsImlhdCI6MTc4NzY5Nzc4MywiaXNzIjoiaHR0cDovL2Fsa2Fzcy5uZXQiLCJhdWQiOiJodHRwOi8vYWxrYXNzLm5ldCJ9.m7ZgiMSzq9URPYKo30dFnFdxXikPuAhb14qIbrYiJoY',
            'cache-control' => 'max-age=0',
            'priority' => 'u=0, i',
            'sec-ch-ua' => '"Not;A=Brand";v="8", "Chromium";v="150", "Google Chrome";v="150"',
            'origin' => 'https://shoof.alkass.net',
            'referer' => 'https://shoof.alkass.net/',
            'sec-ch-ua-mobile' => '?0',
            'sec-ch-ua-platform' => '"Windows"',
            'sec-fetch-dest' => 'document',
            'sec-fetch-mode' => 'navigate',
            'sec-fetch-site' => 'none',
            'sec-fetch-user' => '?1',
            'upgrade-insecure-requests' => '1',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36',
        ];

		$body = Cache::remember("alkassapibody", 300, function () use ($headers, $url) {
	        // Send the request
	        $response = Http::withHeaders($headers)->get($url);
            return $response->body();
        });
        $data = json_decode($body, true);
        $item = collect($data)->firstWhere('id', $channelName);
        $stream_url = $item['body'] ?? null;
        if ($stream_url)
            return response($stream_url, 200, ['Content-Type' => 'text/plain', 'X-Manifest-URL' => $stream_url]);

        // Fallback if the API changes or the session cookie expires
        return response('Failed to fetch or parse stream URL.', 500);
    }
    
    function getFranceStreamUrl(string $channel) 
    {
        if ($channel === "tv5monde") {
			$streamUrl = "https://raw.githubusercontent.com/Paradise-91/ParaTV/main/streams/francetv/v7.m3u8";
			return response($streamUrl, 200, ['Content-Type' => 'text/plain', 'X-Manifest-URL' => $streamUrl]);
		}
        $m3uUrl = 'https://raw.githubusercontent.com/Paradise-91/ParaTV/refs/heads/main/playlists/paratv/group/france/france.m3u';

        // Pro Tip: Cache the result for 1 hour to avoid hitting the remote server on every request
        $streamUrl = null;
        $response = Http::timeout(10)->get($m3uUrl);

        if ($response->failed()) {
            return null;
        }

		// replace dash by space
		$channel = preg_replace('/[_-]/', ' ', $channel);

        $m3uContent = $response->body();

            // Regex breakdown:
            // #EXTINF              : Matches the literal "#EXTINF"
            // [^\n]*               : Matches any characters except a newline (rest of the EXTINF line)
            // tvg-id="TF1\.fr"     : Specifically targets the TF1.fr channel ID (avoids TMC, TFX, etc.)
            // [^\n]*               : Matches the rest of the line
            // \n                   : Matches the newline character
            // \s*                  : Matches any optional whitespace (spaces/tabs)
            // (https?:\/\/[^\s]+)  : Captures the URL (http/https up to the next whitespace/newline)
        //$pattern = '/#EXTINF[^\n]*'.$channel.'[^\n]*\n\s*(https?:\/\/[^\s]+)/i';
        $pattern = '/#EXTINF[^\n]*'.$channel.'[^\n]*\n\s*(https?:\/\/[^\s]+)/i';

        if (preg_match($pattern, $m3uContent, $matches)) {
            $streamUrl = $matches[1]; // Return the captured URL (Group 1)
        }

        if (!$streamUrl) {
            return response()->json([
                'success' => false,
                'message' => $channel.' stream not found or failed to fetch M3U file.'
            ], 404);
        }

        return response($streamUrl, 200, ['Content-Type' => 'text/plain', 'X-Manifest-URL' => $streamUrl]);
    }
}
