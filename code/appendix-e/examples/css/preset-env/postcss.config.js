import postcssPresetEnv from 'postcss-preset-env';

// postcss-preset-env rewrites newer CSS for older browsers: here, Safari
// 15 from 2021, which has none of nesting, light-dark() or relative colors.
export default { plugins: [postcssPresetEnv({ browsers: 'safari 15' })] };
