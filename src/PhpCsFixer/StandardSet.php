<?php

declare(strict_types=1);

namespace Kibanly\CodingStandard\PhpCsFixer;

use PhpCsFixer\RuleSet\RuleSetDefinitionInterface;

/**
 * The code style: `@CodingStandard/standard`, the rules every project applies: @Symfony and its risky rules,
 * the migrations to PHP 8.5 and the newest PHPUnit written out rule by rule (not the @auto sets, which read the
 * project's composer.json), and below them only what the team changes or adds.
 *
 * @see https://cs.symfony.com/doc/rules/index.html
 */
final readonly class StandardSet implements RuleSetDefinitionInterface
{
    public const string NAME = '@CodingStandard/standard';

    #[\Override]
    public function getName(): string
    {
        return self::NAME;
    }

    #[\Override]
    public function getDescription(): string
    {
        return "The coding standard: @Symfony and its risky rules, the migrations to PHP 8.5 and the newest PHPUnit, and the team's own.";
    }

    #[\Override]
    public function isRisky(): bool
    {
        return true;
    }

    #[\Override]
    public function getRules(): array
    {
        return [
            '@Symfony'               => true,
            '@Symfony:risky'         => true,
            'declare_strict_types'   => true,
            'ordered_class_elements' => [
                'order' => ['use_trait', 'case', 'constant', 'property', 'construct', 'destruct', 'method:__invoke', 'phpunit', 'method', 'magic'],
            ],
            'self_static_accessor'       => true,
            'void_return'                => true,
            'native_function_invocation' => ['include' => ['@internal'], 'scope' => 'namespaced', 'strict' => true],

            'array_syntax'                             => ['syntax' => 'short'],
            'list_syntax'                              => ['syntax' => 'short'],
            'no_alias_functions'                       => ['sets' => ['@all']],
            'fully_qualified_strict_types'             => ['import_symbols' => true],
            'no_redundant_readonly_property'           => true,
            'stringable_for_to_string'                 => true,
            'regular_callable_call'                    => true,
            'new_expression_parentheses'               => true,
            'octal_notation'                           => true,
            'phpdoc_readonly_class_comment_to_keyword' => true,
            'random_api_migration'                     => ['replacements' => ['mt_rand' => 'random_int', 'rand' => 'random_int']],
            'use_arrow_functions'                      => true,
            'attribute_empty_parentheses'              => ['use_parentheses' => false],
            'ternary_to_null_coalescing'               => true,
            'assign_null_coalescing_to_coalesce_equal' => true,
            'no_superfluous_elseif'                    => true,
            'simplified_if_return'                     => true,
            'return_assignment'                        => ['skip_named_var_tags' => true],
            'no_useless_printf'                        => true,
            'combine_consecutive_issets'               => true,
            'combine_consecutive_unsets'               => true,

            'explicit_string_variable'    => true,
            'string_implicit_backslashes' => ['single_quoted' => 'ignore'],
            'heredoc_to_nowdoc'           => true,
            'heredoc_indentation'         => true,
            'heredoc_closing_marker'      => true,

            'concat_space'                           => ['spacing' => 'one'],
            'binary_operator_spaces'                 => ['operators' => ['=' => 'align_single_space_minimal', '=>' => 'align_single_space_minimal']],
            'multiline_promoted_properties'          => ['minimum_number_of_parameters' => 2],
            'class_attributes_separation'            => ['elements' => ['method' => 'one', 'trait_import' => 'none', 'case' => 'none', 'const' => 'none', 'property' => 'none']],
            'blank_line_before_statement'            => ['statements' => ['break', 'continue', 'declare', 'return', 'switch', 'throw', 'try', 'yield_from']],
            'no_extra_blank_lines'                   => ['tokens' => ['extra', 'break', 'continue', 'return', 'throw', 'use', 'attribute', 'switch', 'case', 'default', 'parenthesis_brace_block', 'square_brace_block', 'curly_brace_block']],
            'method_argument_space'                  => ['after_heredoc' => true, 'on_multiline' => 'ensure_fully_multiline'],
            'multiline_whitespace_before_semicolons' => ['strategy' => 'no_multi_line'],
            'method_chaining_indentation'            => true,
            'operator_linebreak'                     => ['only_booleans' => false],
            'trailing_comma_in_multiline'            => false,
            'single_line_throw'                      => false,
            'single_line_empty_body'                 => true,
            'no_whitespace_in_empty_array'           => true,

            'multiline_comment_opening_closing' => true,
            'comment_to_phpdoc'                 => ['ignored_tags' => ['todo', 'fixme']],
            'phpdoc_to_comment'                 => [
                'allow_before_return_statement' => true,
                'ignored_tags'                  => ['var', 'phpstan-var', 'psalm-var'],
            ],
            'general_phpdoc_annotation_remove' => ['annotations' => ['author', 'copyright', 'license']],
            'no_superfluous_phpdoc_tags'       => ['allow_hidden_params' => true, 'allow_mixed' => true, 'remove_inheritdoc' => true],
            'phpdoc_array_type'                => true,
            'phpdoc_summary'                   => false,
            'phpdoc_line_span'                 => ['const' => 'single', 'property' => 'single', 'method' => 'multi', 'case' => 'single'],
            'phpdoc_no_duplicate_types'        => true,
            'phpdoc_no_empty_return'           => true,
            'phpdoc_param_order'               => true,
            'phpdoc_types_order'               => ['null_adjustment' => 'always_last', 'sort_algorithm' => 'alpha'],

            'php_unit_assert_new_names'              => true,
            'php_unit_dedicate_assert'               => true,
            'php_unit_dedicate_assert_internal_type' => true,
            'php_unit_expectation'                   => true,
            'php_unit_mock'                          => true,
            'php_unit_namespaced'                    => true,
            'php_unit_no_expectation_annotation'     => true,
            'php_unit_attributes'                    => true,
            'php_unit_test_annotation'               => ['style' => 'annotation'],
            'php_unit_method_casing'                 => ['case' => 'snake_case'],
            'php_unit_data_provider_name'            => ['prefix' => 'provide_', 'suffix' => '_cases'],
            'php_unit_data_provider_method_order'    => ['placement' => 'after'],
            'php_unit_data_provider_return_type'     => true,
            'php_unit_data_provider_static'          => true,
            'php_unit_test_case_static_method_calls' => ['call_type' => 'self', 'target' => 'newest'],
            'php_unit_construct'                     => ['assertions' => ['assertSame', 'assertNotSame']],
            'php_unit_strict'                        => true,
        ];
    }
}
