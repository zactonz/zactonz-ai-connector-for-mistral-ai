<?php

declare( strict_types=1 );

namespace Zactonz\AiConnectorForMistral\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Zactonz\AiConnectorForMistral\Http\MistralRequestAuthentication;
use Zactonz\AiConnectorForMistral\Models\MistralEmbeddingGenerationModel;
use Zactonz\AiConnectorForMistral\Provider\MistralProvider;
use Zactonz\AiConnectorForMistral\Settings\MistralSettings;
use Zactonz\AiConnectorForMistral\Tests\Support\FakeHttpTransporter;
use WordPress\AiClient\Common\Exception\InvalidArgumentException;
use WordPress\AiClient\Messages\DTO\MessagePart;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;

class EmbeddingModelTest extends TestCase {

	private const MODEL_ID = 'zctz-test-embedding';

	protected function setUp(): void {
		zctz_test_reset_credentials();
		if ( ! zctz_test_supports_embeddings() ) {
			$this->markTestSkipped( 'This AI Client build does not provide the embedding model contract.' );
		}

		$GLOBALS['zctz_test_options'] = array();
		zctz_test_seed_settings();
	}

	private function model( FakeHttpTransporter $transporter ): MistralEmbeddingGenerationModel {
		$metadata = new ModelMetadata(
			self::MODEL_ID,
			self::MODEL_ID,
			array( CapabilityEnum::embeddingGeneration() ),
			array()
		);

		$model = new MistralEmbeddingGenerationModel( $metadata, MistralProvider::metadata() );
		$model->setHttpTransporter( $transporter );
		$model->setRequestAuthentication( new MistralRequestAuthentication( 'zctz-test-key' ) );

		return $model;
	}

	public function test_vectors_are_returned_in_request_order(): void {
		$transporter = new FakeHttpTransporter(
			array(
				FakeHttpTransporter::json(
					array(
						'data'  => array(
							array( 'index' => 1, 'embedding' => array( 0.3, 0.4 ) ),
							array( 'index' => 0, 'embedding' => array( 0.1, 0.2 ) ),
						),
						'usage' => array( 'prompt_tokens' => 6, 'total_tokens' => 6 ),
					)
				),
			)
		);

		$result = $this->model( $transporter )->generateEmbeddingResult(
			array( new MessagePart( 'first' ), new MessagePart( 'second' ) )
		);

		$embeddings = $result->getEmbeddings();
		$this->assertCount( 2, $embeddings );
		$this->assertSame( array( 0.1, 0.2 ), $embeddings[0]->toArray() );
		$this->assertSame( array( 0.3, 0.4 ), $embeddings[1]->toArray() );
		$this->assertSame( 2, $result->getDimensions() );
		$this->assertSame( 6, $result->getTokenUsage()->getTotalTokens() );
	}

	public function test_the_request_targets_the_embeddings_endpoint(): void {
		$transporter = new FakeHttpTransporter(
			array(
				FakeHttpTransporter::json(
					array( 'data' => array( array( 'index' => 0, 'embedding' => array( 0.5 ) ) ) )
				),
			)
		);

		$this->model( $transporter )->generateEmbeddingResult( array( new MessagePart( 'only' ) ) );

		$request = $transporter->lastRequest();
		$this->assertNotNull( $request );
		$this->assertStringContainsString(
			ltrim( explode( '?', MistralSettings::decorate_path( 'embeddings', self::MODEL_ID ) )[0], '/' ),
			$request->getUri()
		);

		$body = json_decode( (string) $request->getBody(), true );
		$this->assertSame( self::MODEL_ID, $body['model'] );
		$this->assertSame( array( 'only' ), $body['input'] );
	}

	public function test_an_empty_input_list_is_rejected(): void {
		$this->expectException( InvalidArgumentException::class );

		$this->model( new FakeHttpTransporter( array() ) )->generateEmbeddingResult( array() );
	}

	public function test_a_short_vector_list_is_rejected(): void {
		$this->expectException( ResponseException::class );

		$transporter = new FakeHttpTransporter(
			array(
				FakeHttpTransporter::json(
					array( 'data' => array( array( 'index' => 0, 'embedding' => array( 0.5 ) ) ) )
				),
			)
		);

		$this->model( $transporter )->generateEmbeddingResult(
			array( new MessagePart( 'first' ), new MessagePart( 'second' ) )
		);
	}

	public function test_mismatched_dimensions_are_rejected(): void {
		$this->expectException( ResponseException::class );

		$transporter = new FakeHttpTransporter(
			array(
				FakeHttpTransporter::json(
					array(
						'data' => array(
							array( 'index' => 0, 'embedding' => array( 0.1, 0.2 ) ),
							array( 'index' => 1, 'embedding' => array( 0.3 ) ),
						),
					)
				),
			)
		);

		$this->model( $transporter )->generateEmbeddingResult(
			array( new MessagePart( 'first' ), new MessagePart( 'second' ) )
		);
	}
}
