<?php

class AdminSchoolReviewTest extends \OmegaUp\Test\ControllerTestCase {
    public function testSearchSchoolsRequiresAdminOrSupport(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createUser();

        $login = self::login($identity);

        $this->expectException(
            \OmegaUp\Exceptions\ForbiddenAccessException::class
        );

        \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => 'Universidad',
            ])
        );
    }

    public function testSearchSchoolsAllowsAdminAndSupport(): void {
        $users = [
            \OmegaUp\Test\Factories\User::createAdminUser(),
            \OmegaUp\Test\Factories\User::createSupportUser(),
        ];

        foreach ($users as $user) {
            $login = self::login($user['identity']);

            $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
                new \OmegaUp\Request([
                    'auth_token' => $login->auth_token,
                    'query' => 'Universidad',
                ])
            );

            $this->assertArrayHasKey('schools', $response);
            $this->assertIsArray($response['schools']);
        }
    }

    public function testSearchSchoolsDistinguishesLocations(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createAdminUser();

        $login = self::login($identity);
        $name = \OmegaUp\Test\Utils::createRandomString();

        $schoolIds = [];

        foreach (['QUE', 'JAL'] as $stateId) {
            $response = \OmegaUp\Controllers\School::apiCreate(
                new \OmegaUp\Request([
                    'auth_token' => $login->auth_token,
                    'name' => $name,
                    'country_id' => 'MX',
                    'state_id' => $stateId,
                ])
            );

            $schoolIds[$stateId] = $response['school_id'];
        }

        $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => $name,
            ])
        );

        $schools = array_column($response['schools'], null, 'school_id');

        $this->assertSame(
            [$schoolIds['QUE'], $schoolIds['JAL']],
            array_column($response['schools'], 'school_id')
        );

        $this->assertArrayHasKey($schoolIds['QUE'], $schools);
        $this->assertArrayHasKey($schoolIds['JAL'], $schools);

        foreach ($schoolIds as $stateId => $schoolId) {
            $this->assertSame($name, $schools[$schoolId]['name']);
            $this->assertSame('MX', $schools[$schoolId]['country_id']);
            $this->assertSame($stateId, $schools[$schoolId]['state_id']);
            $this->assertNotEmpty($schools[$schoolId]['country_name']);
            $this->assertNotEmpty($schools[$schoolId]['state_name']);
        }
    }

    public function testSearchSchoolsById(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createAdminUser();

        $login = self::login($identity);
        $name = \OmegaUp\Test\Utils::createRandomString();

        $created = \OmegaUp\Controllers\School::apiCreate(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'name' => $name,
                'country_id' => 'MX',
                'state_id' => 'QUE',
            ])
        );

        $schoolId = $created['school_id'];

        $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => strval($schoolId),
            ])
        );

        $schools = array_column(
            $response['schools'],
            null,
            'school_id'
        );

        $this->assertArrayHasKey($schoolId, $schools);
        $this->assertSame($name, $schools[$schoolId]['name']);
        $this->assertSame('MX', $schools[$schoolId]['country_id']);
        $this->assertSame('QUE', $schools[$schoolId]['state_id']);
        $this->assertNotEmpty($schools[$schoolId]['country_name']);
        $this->assertNotEmpty($schools[$schoolId]['state_name']);
    }

    public function testSearchSchoolsWithNoMatchesReturnsEmptyList(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createAdminUser();

        $login = self::login($identity);

        $query = 'nonexistent-school-' .
            \OmegaUp\Test\Utils::createRandomString();

        $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => $query,
            ])
        );

        $this->assertSame([], $response['schools']);
    }

    public function testSearchSchoolsTreatsWildcardsAsLiteral(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createAdminUser();

        $login = self::login($identity);
        $name = 'School' . \OmegaUp\Test\Utils::createRandomString();

        \OmegaUp\Controllers\School::apiCreate(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'name' => $name,
            ])
        );

        foreach (['%', '_'] as $wildcard) {
            $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
                new \OmegaUp\Request([
                    'auth_token' => $login->auth_token,
                    'query' => $name . $wildcard,
                ])
            );

            $this->assertSame([], $response['schools']);
        }
    }

    public function testSearchSchoolsRejectsEmptyQuery(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createAdminUser();

        $login = self::login($identity);

        $this->expectException(
            \OmegaUp\Exceptions\InvalidParameterException::class
        );

        \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => '   ',
            ])
        );
    }

    public function testSearchSchoolsTreatsSpecialCharactersAsLiteral(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);

        foreach (['%', '_', '!', '\\', "'"] as $character) {
            $name = \OmegaUp\Test\Utils::createRandomString() . $character;
            $created = \OmegaUp\Controllers\School::apiCreate(
                new \OmegaUp\Request([
                    'auth_token' => $login->auth_token,
                    'name' => $name,
                ])
            );
            $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
                new \OmegaUp\Request([
                    'auth_token' => $login->auth_token,
                    'query' => $name,
                ])
            );
            $this->assertContains(
                $created['school_id'],
                array_column($response['schools'], 'school_id')
            );
        }
    }

    public function testSearchSchoolsHandlesOutOfRangeNumericName(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);
        $name = '999999999999999999999999999999';
        $created = \OmegaUp\Controllers\School::apiCreate(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'name' => $name,
            ])
        );

        $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => $name,
            ])
        );
        $this->assertContains(
            $created['school_id'],
            array_column($response['schools'], 'school_id')
        );
    }

    public function testSearchSchoolsUsesAccentInsensitiveCollation(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);
        $suffix = \OmegaUp\Test\Utils::createRandomString();
        $created = \OmegaUp\Controllers\School::apiCreate(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'name' => 'Árbol' . $suffix,
            ])
        );

        $response = \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => 'arbol' . $suffix,
            ])
        );
        $this->assertContains(
            $created['school_id'],
            array_column($response['schools'], 'school_id')
        );
    }

    public function testSearchSchoolsRejectsLongQuery(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);

        $this->expectException(
            \OmegaUp\Exceptions\InvalidParameterException::class
        );
        \OmegaUp\Controllers\Admin::apiSearchSchools(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'query' => str_repeat('x', 129),
            ])
        );
    }

    public function testGetSchoolDetailsRequiresAdminOrSupport(): void {
        ['identity' => $identity] =
            \OmegaUp\Test\Factories\User::createUser();
        $login = self::login($identity);

        $this->expectException(
            \OmegaUp\Exceptions\ForbiddenAccessException::class
        );
        \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'school_id' => '1',
            ])
        );
    }

    public function testGetSchoolDetailsAllowsAdminAndSupport(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        ['identity' => $support] =
            \OmegaUp\Test\Factories\User::createSupportUser();
        $adminLogin = self::login($admin);
        $name = \OmegaUp\Test\Utils::createRandomString();
        $created = \OmegaUp\Controllers\School::apiCreate(
            new \OmegaUp\Request([
                'auth_token' => $adminLogin->auth_token,
                'name' => $name,
                'country_id' => 'MX',
                'state_id' => 'QUE',
            ])
        );

        foreach ([$admin, $support] as $identity) {
            $login = self::login($identity);
            $response = \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
                new \OmegaUp\Request([
                    'auth_token' => $login->auth_token,
                    'school_id' => strval($created['school_id']),
                ])
            );

            $this->assertSame(
                $created['school_id'],
                $response['school']['school_id']
            );
            $this->assertSame($name, $response['school']['name']);
            $this->assertSame('MX', $response['school']['country_id']);
            $this->assertSame('QUE', $response['school']['state_id']);
            $this->assertIsString($response['school']['country_name']);
            $this->assertIsString($response['school']['state_name']);
            $this->assertSame([
                'identities_schools' => 0,
                'courses' => 0,
                'user_rank' => 0,
                'submissions' => 0,
                'coder_of_the_month' => 0,
                'school_of_the_month' => 0,
                'schools_problems_solved_per_month' => 0,
            ], $response['reference_counts']);
        }
    }

    public function testGetSchoolDetailsRejectsInvalidSchoolId(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);

        $this->expectException(
            \OmegaUp\Exceptions\InvalidParameterException::class
        );
        \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'school_id' => '1.5',
            ])
        );
    }

    public function testGetSchoolDetailsRejectsZeroSchoolId(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);

        $this->expectException(
            \OmegaUp\Exceptions\InvalidParameterException::class
        );
        \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'school_id' => '0',
            ])
        );
    }

    public function testGetSchoolDetailsReportsMissingSchool(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);

        $this->expectException(
            \OmegaUp\Exceptions\NotFoundException::class
        );
        \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'school_id' => '2147483647',
            ])
        );
    }

    public function testGetSchoolDetailsRejectsOutOfRangeSchoolId(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        $login = self::login($admin);

        $this->expectException(
            \OmegaUp\Exceptions\InvalidParameterException::class
        );
        \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'school_id' => '2147483648',
            ])
        );
    }

    public function testGetSchoolDetailsCountsDirectReferences(): void {
        ['identity' => $admin] =
            \OmegaUp\Test\Factories\User::createAdminUser();
        ['user' => $user, 'identity' => $student] =
            \OmegaUp\Test\Factories\User::createUser();
        $login = self::login($admin);
        $created = \OmegaUp\Controllers\School::apiCreate(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'name' => \OmegaUp\Test\Utils::createRandomString(),
            ])
        );
        $schoolId = $created['school_id'];
        $connection = \OmegaUp\MySQLConnection::getInstance();

        $connection->Execute(
            'INSERT INTO Identities_Schools (identity_id, school_id) VALUES (?, ?)',
            [$student->identity_id, $schoolId]
        );
        $course = \OmegaUp\Test\Factories\Course::createCourse();
        $connection->Execute(
            'UPDATE Courses SET school_id = ? WHERE alias = ?',
            [$schoolId, $course['course_alias']]
        );
        $connection->Execute(
            'INSERT INTO User_Rank (user_id, username, school_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE school_id = ?',
            [$user->user_id, $student->username, $schoolId, $schoolId]
        );
        $problem = \OmegaUp\Test\Factories\Problem::createProblem();
        $connection->Execute(
            'INSERT INTO Submissions (identity_id, problem_id, guid, language, verdict, school_id) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $student->identity_id,
                $problem['problem']->problem_id,
                md5(\OmegaUp\Test\Utils::createRandomString()),
                'py3',
                'AC',
                $schoolId,
            ]
        );
        $connection->Execute(
            'INSERT INTO Coder_Of_The_Month (user_id, time, ranking, school_id) VALUES (?, ?, ?, ?)',
            [$user->user_id, '2037-06-01', 1, $schoolId]
        );
        $connection->Execute(
            'INSERT INTO School_Of_The_Month (school_id, time, ranking) VALUES (?, ?, ?)',
            [$schoolId, '2037-06-01', 1]
        );
        $connection->Execute(
            'INSERT INTO Schools_Problems_Solved_Per_Month (school_id, time, problems_solved) VALUES (?, ?, ?)',
            [$schoolId, '2037-06-01', 1]
        );

        $response = \OmegaUp\Controllers\Admin::apiGetSchoolDetails(
            new \OmegaUp\Request([
                'auth_token' => $login->auth_token,
                'school_id' => strval($schoolId),
            ])
        );
        $this->assertNull($response['school']['country_id']);
        $this->assertNull($response['school']['state_id']);
        $this->assertNull($response['school']['country_name']);
        $this->assertNull($response['school']['state_name']);
        $this->assertSame([
            'identities_schools' => 1,
            'courses' => 1,
            'user_rank' => 1,
            'submissions' => 1,
            'coder_of_the_month' => 1,
            'school_of_the_month' => 1,
            'schools_problems_solved_per_month' => 1,
        ], $response['reference_counts']);
    }
}
